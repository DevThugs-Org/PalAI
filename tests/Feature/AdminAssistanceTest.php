<?php

namespace Tests\Feature;

use App\Models\AssistanceApplication;
use App\Models\AssistanceProgram;
use App\Models\AuditLog;
use App\Models\IncomeLossReport;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminAssistanceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role_id' => Role::whereName('admin')->sole()->id]);
        $this->actingAs($this->admin);
    }

    public function test_programs_and_links(): void
    {
        $this->get('/admin')->assertSee(route('admin.assistance.create'));
        $this->get('/admin/assistance/create')->assertOk();
        $data = ['name' => 'Seed % fund', 'eligibility' => 'Local', 'description' => 'Seeds', 'opens_on' => today()->toDateString(), 'closes_on' => today()->toDateString()];
        $this->post('/admin/assistance', $data)->assertSessionHasNoErrors();
        $p = AssistanceProgram::sole();
        AssistanceApplication::factory()->count(2)->create(['assistance_program_id' => $p->id, 'status' => 'submitted', 'submitted_at' => now()]);
        AssistanceProgram::factory()->create(['opens_on' => today()->addDay()]);
        $this->get('/admin/assistance?state=open&q=%25')->assertOk()->assertViewHas('programs', fn ($rows) => $rows->total() === 1 && $rows->first()->count_submitted === 2);
        $this->get("/admin/assistance/$p->id/edit")->assertOk()->assertSee(__('admin.warning_program'));
        $this->post("/admin/assistance/$p->id", ['name' => 'Changed'] + $data)->assertSessionHasNoErrors();
        $this->assertSame('Changed', $p->fresh()->name);
        $this->get('/admin/assistance?state=bad')->assertRedirect('/admin/assistance');
    }

    public function test_application_queue_and_decision(): void
    {
        $b = AssistanceApplication::factory()->create(['status' => 'under_review', 'submitted_at' => now()]);
        $a = AssistanceApplication::factory()->create(['status' => 'submitted', 'submitted_at' => now()->subDay()]);
        $url = "/admin/applications/$a->id";
        $this->get('/admin/applications')->assertOk()->assertDontSee('Seed replacement')->assertViewHas('items', fn ($items) => $items->pluck('id')->all() === [$a->id, $b->id]);
        $date = today()->subDay()->toDateString();
        $this->get("/admin/applications?from=$date&to=$date&program=$a->assistance_program_id&q=%23$a->id")->assertViewHas('items', fn ($items) => $items->total() === 1);
        $this->get("/admin/farmers/$a->user_id")->assertSee(url($url));
        $this->get($url)->assertOk()->assertSee('Seed replacement')->assertSee($a->program->eligibility);
        $this->post("$url/start")->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('name="decision"', false);
        $data = ['decision' => 'approved', 'review_note' => 'A private decision'];
        $this->post("$url/decide", $data)->assertRedirect($url);
        $this->post("$url/decide", $data)->assertSessionHasErrors('status');
        $this->assertCount(1, $a->user->notifications);
        $html = $this->get($url)->assertOk()->assertSee(__('admin.finished'))->assertDontSee('name="decision"', false)->getContent();
        $this->assertSame(1, substr_count($html, 'A private decision'));
        $this->get('/admin')->assertSee(url($url))->assertDontSee('A private decision');
    }

    public function test_pesos_and_validation(): void
    {
        foreach (['0', '1.50'] as $amount) {
            $r = IncomeLossReport::factory()->create(['status' => 'submitted']);
            $url = "/admin/income-loss/$r->id";
            $this->post("$url/start")->assertRedirect($url);
            $this->get($url)->assertOk()->assertSee('verified_pesos')->assertSee('₱120.00');
            $data = ['decision' => 'verified', 'review_note' => 'Review', 'verified_pesos' => $amount];
            $this->post("$url/decide", $data)->assertRedirect($url);
            $this->assertSame($amount === '0' ? 0 : 150, (int) $r->fresh()->verified_centavos);
            $this->assertSame('verified', $r->fresh()->status->value);
            $this->get($url)->assertSee($amount === '0' ? '₱0.00' : '₱1.50');
            $this->post("$url/decide", $data)->assertSessionHasErrors('status');
            $this->assertCount(1, $r->user->notifications);
        }
        $r = IncomeLossReport::factory()->create(['status' => 'under_review']);
        $url = "/admin/income-loss/$r->id/decide";
        foreach (['1.505', '-1', 'abc'] as $bad) {
            $this->post($url, ['verified_pesos' => $bad] + $data)->assertSessionHasErrors('verified_pesos');
        }
        $data['verified_pesos'] = '120.01';
        $this->post($url, $data)->assertSessionHasErrors('confirm_over_claim');
        $this->post($url, $data + ['confirm_over_claim' => '1'])->assertSessionHasNoErrors();
        $this->assertEquals(12001, $r->fresh()->verified_centavos);
    }

    public function test_returns_and_rejections_ignore_amount(): void
    {
        foreach ([['returned', 'bad'], ['returned', '999'], ['rejected', '999']] as [$decision,$amount]) {
            $r = IncomeLossReport::factory()->create(['status' => 'under_review']);
            $url = "/admin/income-loss/$r->id";
            $this->post("$url/decide", ['decision' => $decision, 'verified_pesos' => $amount, 'review_note' => 'Explain'])->assertRedirect($url);
            $this->assertNull($r->fresh()->verified_centavos);
            $this->get($url)->assertOk()->assertDontSee('name="decision"', false)->assertSee(__($decision === 'returned' ? 'admin.returned_note' : 'admin.finished'));
            if ($decision === 'returned') {
                $r->refresh()->submit();
                $this->get($url)->assertSee(__('admin.previous_note'));
            }
        }
    }

    public function test_loss_filters_and_evidence_privacy(): void
    {
        $disk = Storage::fake('local');
        $a = AssistanceApplication::factory()->create();
        $r = IncomeLossReport::factory()->create();
        $this->get("/admin/applications/$a->id")->assertForbidden();
        $this->get("/admin/income-loss/$r->id")->assertForbidden();
        $r->submit();
        $late = IncomeLossReport::factory()->create(['status' => 'submitted', 'cause' => 'Flood', 'updated_at' => now()->addHour()]);
        $this->get('/admin/income-loss')->assertOk()->assertViewHas('items', fn ($rows) => $rows->pluck('id')->all() === [$r->id, $late->id]);
        $this->get('/admin/income-loss?cause=Storm&from='.today()->toDateString())->assertViewHas('items', fn ($rows) => $rows->total() === 1);
        $disk->put($r->evidence_path, 'evidence');
        $this->actingAs($r->user)->get("/farmer/assistance/losses/$r->id/evidence")->assertOk();
        $this->assertDatabaseMissing('audit_logs', ['action' => 'EvidenceDownloaded']);
        $this->actingAs($this->admin)->get("/admin/income-loss/$r->id/evidence")->assertOk();
        $this->assertSame($this->admin->id, AuditLog::whereAction('EvidenceDownloaded')->sole()->actor_id);
    }
}
