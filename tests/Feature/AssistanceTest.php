<?php

namespace Tests\Feature;

use App\Models\AssistanceApplication;
use App\Models\AssistanceProgram;
use App\Models\CropSeason;
use App\Models\IncomeLossReport;
use App\Models\InfoMaterial;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssistanceTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role_id' => Role::whereName('admin')->firstOrFail()->id]);
    }

    public function test_program_dates_duplicates_and_review(): void
    {
        $p = AssistanceProgram::factory()->create(['closes_on' => today()]);
        $farmer = User::factory()->create();
        $url = "/farmer/assistance/programs/$p->id";
        $data = ['statement' => 'Seeds'];
        $this->actingAs($farmer)->post($url, $data)->assertSessionHasNoErrors();
        $this->post($url, $data)->assertSessionHasErrors('program');
        $a = AssistanceApplication::sole();
        $url = "/farmer/assistance/applications/$a->id";
        $this->travel(2)->days();
        $this->post("$url/submit")->assertSessionHasErrors('program');
        $this->travelBack();
        foreach (['submit', 'withdraw', 'reopen', 'submit'] as $action) {
            $this->post("$url/$action")->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->post("$url/submit")->assertSessionHasErrors('status');
        $this->post($url, $data)->assertForbidden();
        $this->actingAs($this->admin())->post("/admin/applications/$a->id/start")->assertRedirect();
        $this->post("/admin/applications/$a->id/decide", ['decision' => 'approved', 'review_note' => 'Eligible'])->assertRedirect();
        $this->assertSame('approved', $a->fresh()->status->value);
        $this->assertCount(1, $farmer->notifications);
    }

    public function test_evidence_and_returned_loss(): void
    {
        Storage::fake('local');
        $season = CropSeason::factory()->create();
        $user = $season->farmPlot->farm->user;
        $data = ['crop_season_id' => $season->id, 'occurred_on' => today()->toDateString(), 'cause' => 'Storm', 'claimed_centavos' => 200, 'evidence' => UploadedFile::fake()->createWithContent('file.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='))];
        $other = User::factory()->create();
        $this->actingAs($other)->post('/farmer/assistance/losses', $data)->assertForbidden();
        $this->actingAs($user)->post('/farmer/assistance/losses', $data)->assertRedirect()->assertSessionHasNoErrors();
        $r = IncomeLossReport::sole();
        $url = "/farmer/assistance/losses/$r->id";
        $this->get("$url/evidence")->assertOk();
        $this->actingAs($other)->get("$url/evidence")->assertForbidden();
        $admin = $this->admin();
        unset($data['evidence']);
        foreach (['returned', 'verified'] as $decision) {
            $this->actingAs($user)->post($url, $data)->assertRedirect();
            $this->post("$url/submit")->assertRedirect()->assertSessionHasNoErrors();
            $this->post($url, $data)->assertForbidden();
            $this->actingAs($admin)->get("/admin/income-loss/$r->id/evidence")->assertOk();
            $this->post("/admin/income-loss/$r->id/start")->assertRedirect();
            $this->post("/admin/income-loss/$r->id/decide", ['decision' => $decision, 'verified_centavos' => 150, 'review_note' => 'Checked'])->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame($decision, $r->refresh()->status->value);
        }
        $this->assertEquals(200, $r->claimed_centavos);
        $this->assertEquals(150, $r->verified_centavos);
        $this->assertCount(2, $user->notifications);
    }

    public function test_program_and_material_management(): void
    {
        $this->actingAs($this->admin());
        $program = ['name' => 'Seeds', 'description' => 'Seed replacement', 'eligibility' => 'Farmers', 'opens_on' => today()->toDateString(), 'closes_on' => today()->subDay()->toDateString()];
        $this->post('/admin/assistance', $program)->assertSessionHasErrors('closes_on');
        $program['closes_on'] = today()->toDateString();
        $this->post('/admin/assistance', $program)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue(AssistanceProgram::sole()->isOpen());
        $this->post('/admin/materials', ['title' => 'Rice', 'category' => 'Seeds', 'locale' => 'en', 'body' => 'Seed care'])->assertRedirect()->assertSessionHasNoErrors();
        $item = InfoMaterial::sole();
        foreach (['published', 'archived', 'draft'] as $status) {
            $this->post("/admin/materials/$item->id/$status")->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame($status, $item->refresh()->status->value);
        }
    }

    public function test_pages_and_publication(): void
    {
        $this->withoutVite();
        $item = InfoMaterial::factory()->create();
        $a = AssistanceApplication::factory()->create();
        $r = IncomeLossReport::factory()->create();
        $r->submit();
        $a->submit();
        $admin = $this->admin();
        $this->actingAs($admin);
        foreach (['materials', 'assistance', 'income-loss', 'applications'] as $page) {
            $this->get("/admin/$page")->assertOk();
        }
        $this->actingAs($r->user)->get('/farmer/assistance')->assertOk();
        $this->actingAs($a->user)->get('/farmer/assistance')->assertOk();
        $this->get('/farmer/materials')->assertOk()->assertDontSee($item->title);
        $this->actingAs($admin)->post("/admin/materials/$item->id/published")->assertRedirect();
        $this->actingAs($a->user)->get('/farmer/materials')->assertOk()->assertSee($item->title);
    }
}
