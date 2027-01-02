<?php

namespace Tests\Feature;

use App\Models\AssistanceApplication;
use App\Models\Association;
use App\Models\AssociationMember;
use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\Farm;
use App\Models\Harvest;
use App\Models\IncomeLossReport;
use App\Models\Role;
use App\Models\User;
use App\Services\EditVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPeopleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role_id' => Role::whereName('admin')->sole()->id]);
        $this->actingAs($this->admin);
    }

    public function test_search_and_paging(): void
    {
        $group = Association::factory()->create(['name' => 'West%_!', 'province' => 'Cebu']);
        $farmer = User::factory()->create(['name' => 'West%_!', 'phone' => '555-1234']);
        AssociationMember::factory()->create(['user_id' => $farmer->id, 'association_id' => $group->id, 'status' => 'pending']);
        AssociationMember::factory()->create(['user_id' => $farmer->id, 'status' => 'active']);
        User::factory()->count(26)->create(['name' => 'West']);
        $this->get('/admin/farmers?q=%25_!')->assertOk()->assertViewHas('items', fn ($items) => $items->total() === 1);
        $this->get('/admin/farmers?q=West&status=unassigned')->assertViewHas('items', fn ($items) => $items->total() === 26 && str_contains($items->nextPageUrl(), 'q=West') && str_contains($items->nextPageUrl(), 'status=unassigned'));
        $this->get("/admin/farmers?q=555&association=$group->id&status=pending")->assertSee($farmer->email);
        $this->get("/admin/farmers?q=555&association=$group->id&status=active")->assertDontSee($farmer->email);
        $this->get('/admin/associations?q=%25_!&province=Cebu')->assertViewHas('items', fn ($items) => $items->total() === 1);
        $this->get('/admin/farmers?status=bad')->assertRedirect('/admin/farmers');
    }

    public function test_profile_privacy_totals_and_memberships(): void
    {
        $h = Harvest::factory()->create();
        $s = $h->cropSeason;
        $f = $s->farmPlot->farm->user;
        $s->farmPlot->farm->update(['latitude' => 10.1234567]);
        Expense::factory()->count(2)->create(['crop_season_id' => $s->id, 'amount_centavos' => 123456]);
        $app = AssistanceApplication::factory()->create(['user_id' => $f->id]);
        $loss = IncomeLossReport::factory()->create(['user_id' => $f->id, 'crop_season_id' => $s->id]);
        foreach (['left', 'rejected'] as $status) {
            AssociationMember::factory()->create(['user_id' => $f->id, 'status' => $status]);
        }
        $url = "/admin/farmers/$f->id";
        $this->get($url)->assertOk()->assertSee('₱2,469.12')->assertSee('10 kg')->assertDontSee('10.1234567')->assertDontSee($app->program->name)
            ->assertViewHas('losses', fn ($rows) => $rows->isEmpty())->assertSee(__('admin.left'))->assertSee(__('admin.again'))->assertDontSee('/admin/members/');
        foreach (['active', 'pending', 'suspended'] as $status) {
            AssociationMember::factory()->create(['user_id' => $f->id, 'status' => $status]);
        }
        $this->get($url)->assertSee(__('admin.other'))->assertDontSee('value="active"', false)->assertSee('value="rejected"', false)->assertSee('value="suspended"', false);
    }

    public function test_association_edits_and_audit(): void
    {
        $a = Association::factory()->create();
        $url = "/admin/associations/$a->id";
        $this->get('/admin/associations/create')->assertOk();
        $this->get("$url/edit")->assertOk()->assertSee(__('admin.move'));
        $data = $a->only(['name', 'municipality', 'province']);
        $v = EditVersion::of($a->fresh(), EditVersion::ASSOCIATION);
        $this->put($url, $data + ['contact' => 'Private', 'version' => $v])->assertRedirect($url);
        $this->put($url, $data + ['contact' => 'Private'])->assertSessionHasNoErrors();
        $this->from("$url/edit")->put($url, $data + ['contact' => 'Typed', 'version' => $v])->assertSessionHasErrors('version');
        $this->get("$url/edit")->assertSee('Typed')->assertSee('Private')->assertSee(EditVersion::of($a->fresh(), EditVersion::ASSOCIATION));
        $other = Association::factory()->create();
        $this->put($url, $other->only(array_keys($data)))->assertSessionHasErrors('name');
        $this->put($url, ['name' => ''])->assertSessionHasErrors(['name', 'province', 'municipality']);
        $row = AuditLog::whereAction('AssociationUpdated')->sole();
        $this->assertSame('Association', $row->subject_type);
        $this->assertSame(['fields' => ['contact']], $row->context);
    }

    public function test_member_area_and_officer_password(): void
    {
        $a = Association::factory()->create();
        foreach (['active', 'pending', 'suspended'] as $state) {
            $m = AssociationMember::factory()->create(['association_id' => $a->id, 'status' => $state]);
            Farm::factory()->create(['user_id' => $m->user_id, 'area_ha' => 3.25]);
        }
        $url = "/admin/associations/$a->id";
        $this->get($url)->assertOk()->assertSee('3.25 ha')->assertSee(__('admin.password'));
        $this->from($url)->post("$url/officer", ['password' => 'sensitive-test', 'password_confirmation' => 'sensitive-test'])->assertSessionHasErrors('email');
        $this->assertArrayNotHasKey('password', session()->getOldInput());
        $this->assertArrayNotHasKey('password_confirmation', session()->getOldInput());
        $this->get($url)->assertDontSee('sensitive-test');
    }

    public function test_role_boundaries(): void
    {
        $a = Association::factory()->create();
        $f = User::factory()->create();
        $this->get('/admin/farmers/'.$this->admin->id)->assertNotFound();
        $this->post('/admin/farmers/'.$this->admin->id, ['name' => 'Changed'])->assertForbidden();
        foreach ([$f, User::factory()->create(['role_id' => Role::whereName('association')->sole()->id])] as $user) {
            $this->actingAs($user);
            foreach (["farmers/$f->id", 'associations/create', "associations/$a->id", "associations/$a->id/edit"] as $path) {
                $this->get('/admin/'.$path)->assertForbidden();
            }
            $this->put("/admin/associations/$a->id", [])->assertForbidden();
        }
    }
}
