<?php

namespace Tests\Feature;

use App\Domain\Membership\Enums\MembershipStatus;
use App\Models\AssistanceProgram;
use App\Models\Association;
use App\Models\AuditLog;
use App\Models\IncomeLossReport;
use App\Models\InfoMaterial;
use App\Models\Role;
use App\Models\User;
use App\Services\EditVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role_id' => Role::whereName('admin')->firstOrFail()->id]));
    }

    private function entry(string $action, string $type, array $fields): void
    {
        $row = AuditLog::whereAction($action)->sole();
        $this->assertSame($type, $row->subject_type);
        $this->assertSame(['fields' => $fields], $row->context);
    }

    public function test_edits(): void
    {
        $f = User::factory()->create();
        $url = "/admin/farmers/$f->id";
        $v = EditVersion::of($f->fresh(), EditVersion::FARMER);
        $this->post($url, ['name' => 'New name'])->assertSessionHasNoErrors();
        $this->post($url, ['name' => 'New name'])->assertSessionHasNoErrors();
        $this->from('/admin/farmers')->post($url, ['name' => 'Typed name', 'version' => $v, '_record' => $f->id])->assertSessionHasErrors('version');
        $this->get('/admin/farmers')->assertSee('Typed name')->assertSee('New name');
        $this->assertSame('New name', $f->fresh()->name);
        $this->entry('FarmerUpdated', 'User', ['name']);
    }

    public function test_associations(): void
    {
        $data = ['name' => 'West', 'municipality' => 'Bogo', 'province' => 'Cebu'];
        $this->post('/admin/associations', $data)->assertSessionHasNoErrors();
        $this->post('/admin/associations', $data)->assertSessionHasErrors('name');
        $this->entry('AssociationCreated', 'Association', array_keys($data));
        $a = Association::sole();
        $f = User::factory()->create();
        $a->members()->create(['user_id' => $f->id])->transition(MembershipStatus::Active, auth()->id());
        $a->members()->create(['user_id' => User::factory()->create()->id, 'position' => 'officer'])->transition(MembershipStatus::Active, auth()->id());
        $a->members()->create(['user_id' => User::factory()->create()->id]);
        $this->get('/admin/associations')->assertViewHas('items', fn ($items) => $items->first()->members_count === 1);
        $b = Association::create(array_replace($data, ['name' => 'East']));
        $m = $b->members()->create(['user_id' => $f->id]);
        $this->post("/admin/members/$m->id", ['status' => 'active'])->assertSessionHasErrors('status');
        $this->assertSame('pending', $m->fresh()->status->value);
    }

    public function test_programs_and_materials(): void
    {
        $p = ['name' => 'Seeds', 'description' => 'Plant', 'eligibility' => 'All', 'opens_on' => '2026-01-01', 'closes_on' => '2026-12-31'];
        $this->post('/admin/assistance', $p)->assertSessionHasNoErrors();
        $this->entry('ProgramCreated', 'AssistanceProgram', array_keys($p));
        $p['name'] = 'Rice';
        $this->post('/admin/assistance/'.AssistanceProgram::sole()->id, $p)->assertSessionHasNoErrors();
        $this->entry('ProgramUpdated', 'AssistanceProgram', ['name']);
        $d = ['title' => 'Guide', 'category' => 'Rice', 'body' => 'Private', 'locale' => 'en'];
        $this->post('/admin/materials', $d)->assertSessionHasNoErrors();
        $this->entry('MaterialCreated', 'InfoMaterial', array_keys($d));
        $url = '/admin/materials/'.InfoMaterial::sole()->id;
        $d['title'] = 'Guide 2';
        for ($i = 0; $i < 14; $i++) {
            $this->post($url, $d)->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->entry('MaterialUpdated', 'InfoMaterial', ['title']);
        $this->post("$url/published")->assertRedirect();
        $this->entry('MaterialStatusChanged', 'InfoMaterial', ['status']);
        $this->get('/admin/reports/export')->assertOk();
    }

    public function test_missing_and_private_evidence(): void
    {
        $disk = Storage::fake('local');
        $r = IncomeLossReport::factory()->create(['status' => 'submitted']);
        $url = "/admin/income-loss/$r->id/evidence";
        $this->get($url)->assertNotFound();
        $this->assertDatabaseMissing('audit_logs', ['action' => 'EvidenceDownloaded']);
        $disk->put($r->evidence_path, 'test');
        $this->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame('IncomeLossReport', AuditLog::whereAction('EvidenceDownloaded')->sole()->subject_type);
    }
}
