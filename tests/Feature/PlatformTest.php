<?php

namespace Tests\Feature;

use App\Models\Association;
use App\Models\AssociationMember;
use App\Models\AuditLog;
use App\Models\CropSeason;
use App\Models\Expense;
use App\Models\Harvest;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\ResetAccountPassword as ResetPassword;
use App\Services\SubscriptionBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function account(string $role): User
    {
        return User::factory()->create(['role_id' => Role::whereName($role)->sole()->id]);
    }

    public function test_public_registration_language_reset_and_audit(): void
    {
        foreach (['/', '/register', '/login', '/forgot-password'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/farmer')->assertRedirect('/login');
        $data = ['name' => 'F', 'email' => 'f@example.test', 'password' => 'synthetic-passphrase', 'password_confirmation' => 'synthetic-passphrase', 'role_id' => 3];
        $this->post('/register', $data)->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', array_intersect_key($data, array_flip(['email', 'password'])))->assertRedirect('/farmer');
        $user = User::sole();
        $this->assertSame('farmer', $user->role->name);
        $this->post('/language', ['locale' => 'ceb'])->assertRedirect();
        $this->get('/farmer')->assertOk()->assertSee('lang="ceb"', false);
        $this->assertSame('ceb', $user->fresh()->locale);
        $this->post('/logout')->assertRedirect('/');
        Notification::fake();
        $this->post('/forgot-password', ['email' => $user->email])->assertRedirect();
        Notification::assertSentTo($user, ResetPassword::class, function ($notice) use ($user) {
            $this->get('/reset-password/'.$notice->token)->assertOk();
            $this->post('/reset-password', ['email' => $user->email, 'token' => $notice->token, 'password' => 'updated-passphrase', 'password_confirmation' => 'updated-passphrase'])->assertRedirect('/login');

            return true;
        });
        $this->post('/login', ['email' => $user->email, 'password' => 'updated-passphrase'])->assertRedirect('/farmer');
        $this->assertDatabaseCount('audit_logs', 2);
        $this->expectException(\LogicException::class);
        AuditLog::first()->update(['action' => 'deleted']);
    }

    public function test_dashboard_boundaries_and_management_pages(): void
    {
        $pages = ['admin' => ['farmers', 'associations', 'audit', 'reports'], 'association' => ['announcements', 'members', 'subscription', 'records', 'farms'], 'farmer' => ['profile', 'reports', 'disease']];
        foreach ($pages as $role => $paths) {
            $user = $this->account($role);
            if ($role === 'association') {
                AssociationMember::factory()->create(['user_id' => $user->id, 'position' => 'officer', 'status' => 'active']);
            }
            $this->actingAs($user);
            $this->get('/login')->assertRedirect('/'.$role);
            foreach (array_keys($pages) as $area) {
                $this->get('/'.$area)->assertStatus($area === $role ? 200 : 403);
            }
            foreach ($paths as $path) {
                $this->get('/'.$role.'/'.$path)->assertOk();
            }
        }
    }

    public function test_membership_payment_notifications_and_report_scope(): void
    {
        $admin = $this->account('admin');
        $this->flushSession();
        $this->actingAs($admin)->post('/admin/associations', ['name' => 'North', 'province' => 'Cebu', 'municipality' => 'Bogo'])->assertSessionHasNoErrors();
        $group = Association::sole();
        $this->post("/admin/associations/$group->id/officer", ['name' => 'Officer', 'email' => 'o@example.test', 'password' => 'example-test', 'password_confirmation' => 'example-test'])->assertSessionHasNoErrors();
        $officer = User::whereEmail('o@example.test')->sole();
        $season = CropSeason::factory()->create();
        $farmer = $season->farmPlot->farm->user;
        $this->flushSession();
        $this->actingAs($farmer)->post("/farmer/profile/join/$group->id")->assertRedirect();
        $member = $farmer->memberships()->sole();
        $other = AssociationMember::factory()->create();
        $this->flushSession();
        $this->actingAs($officer)->post("/association/members/$other->id", ['status' => 'active'])->assertForbidden();
        $this->post("/association/members/$member->id", ['status' => 'active'])->assertRedirect();
        $this->get('/association/members')->assertOk();
        $this->get('/association/reports')->assertForbidden();
        $period = ['plan' => 'Annual', 'payment_reference' => 'ABC', 'starts_on' => today()->toDateString(), 'ends_on' => today()->addYear()->toDateString(), 'price_centavos' => 10000];
        $this->post('/association/subscription', $period)->assertSessionHasNoErrors();
        $this->post('/association/subscription', $period)->assertSessionHasErrors('payment_reference');
        $this->post('/association/subscription', ['payment_reference' => 'XYZ'] + $period)->assertSessionHasErrors('starts_on');
        $sub = Subscription::sole();
        $this->flushSession();
        $this->actingAs($admin)->get('/admin/associations')->assertOk()->assertSee('ABC');
        $this->get('/admin/farmers')->assertOk();
        $this->post("/admin/associations/payments/$sub->id/confirm")->assertRedirect();
        $this->flushSession();
        $this->actingAs($officer)->post('/association/announcements', ['message' => 'Meeting'])->assertRedirect();
        Expense::factory()->count(2)->create(['crop_season_id' => $season->id, 'amount_centavos' => 1100]);
        Harvest::factory()->count(2)->create(['crop_season_id' => $season->id, 'quantity_kg' => 15]);
        Expense::factory()->create(['amount_centavos' => 900]);
        $this->get('/association/reports')->assertOk()->assertSee('2200')->assertSee('30');
        $this->get('/association/reports/export')->assertDownload('palai.csv');
        $this->flushSession();
        $this->actingAs($farmer)->get('/notifications')->assertOk()->assertSee('Meeting');
        $this->post("/farmer/profile/leave/$member->id")->assertRedirect();
        $this->flushSession();
        $this->actingAs($officer)->get('/association/reports')->assertDontSee('2200');
        $this->travel(367)->days();
        app(SubscriptionBillingService::class)->expire();
        $this->assertSame('expired', $sub->fresh()->status->value);
        $this->post('/association/announcements', ['message' => 'Meeting'])->assertForbidden();
        $this->flushSession();
        $this->actingAs($farmer)->get('/farmer/reports')->assertOk()->assertSee('2200');
    }
}
