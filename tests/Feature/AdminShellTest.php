<?php

namespace Tests\Feature;

use App\Models\AssociationMember;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class AdminShellTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = ['', 'farmers', 'associations', 'assistance', 'applications', 'income-loss', 'materials', 'reports', 'subscriptions', 'monitoring', 'audit'];

    private function account(string $role): User
    {
        return User::factory()->create(['role_id' => Role::whereName($role)->sole()->id]);
    }

    public function test_access_and_other_dashboards(): void
    {
        foreach (self::PAGES as $page) {
            $this->get('/admin/'.$page)->assertRedirect('/login');
        }
        foreach (['farmer', 'association'] as $role) {
            $user = $this->account($role);
            if ($role === 'association') {
                AssociationMember::factory()->create(['user_id' => $user->id, 'position' => 'officer', 'status' => 'active']);
            }
            $this->actingAs($user)->get('/'.$role)->assertOk();
            foreach ([...self::PAGES, 'reports/export'] as $page) {
                $this->get('/admin/'.$page)->assertForbidden();
            }
        }
    }

    public function test_admin_pages_and_statuses_in_each_language(): void
    {
        $admin = $this->account('admin');
        foreach (['en', 'fil', 'ceb'] as $locale) {
            $admin->locale = $locale;
            $this->actingAs($admin);
            foreach (self::PAGES as $page) {
                $response = $this->get('/admin/'.$page)->assertOk()->assertSee('lang="'.$locale.'"', false)->assertSee(__('admin.notice'))->assertSee('href="#content"', false);
                $this->assertSame(1, substr_count($response->getContent(), '<h1'));
                $sidebar = explode('</aside>', $response->getContent())[0];
                $this->assertStringNotContainsString(url('/admin/subscriptions'), $sidebar);
                $this->assertStringContainsString(__('admin.collapse_sidebar'), $sidebar);
                if ($page !== 'subscriptions') {
                    $this->assertStringContainsString('aria-current="page"', $sidebar);
                }
                if (! $page) {
                    foreach (['farmers', 'associations', 'assistance', 'materials', 'reports', 'monitoring', 'audit'] as $link) {
                        $response->assertSee(url('/admin/'.$link));
                    }
                }
            }
            foreach (['assistance' => 'submitted under_review approved rejected withdrawn verified returned draft published archived', 'farming' => 'draft submitted verified returned planned active harvested cancelled abandoned', 'common.status' => 'pending active suspended rejected left cancelled expired', 'admin.program' => 'open upcoming closed'] as $group => $states) {
                foreach (explode(' ', $states) as $status) {
                    $key = "$group.$status";
                    $this->assertTrue(app('translator')->hasForLocale($key, $locale), "$locale $key");
                    $this->assertStringContainsString(e(__($key)), Blade::render('<x-admin.badge :status="$status" :group="$group" />', compact('status', 'group')));
                }
            }
        }
    }

    public function test_payment_actions(): void
    {
        $ended = Subscription::factory()->create(['starts_on' => today()->subMonth(), 'ends_on' => today()->subDay()]);
        $current = Subscription::factory()->create(['starts_on' => today()->subWeek(), 'ends_on' => today(), 'payment_reference' => 'ABC']);
        $this->actingAs($this->account('admin'))->get('/admin/subscriptions')->assertOk()->assertSee('ABC')->assertSee(__('admin.ended'))->assertDontSee(route('admin.associations.confirm', $ended))->assertSee(route('admin.associations.cancel', $ended))->assertSee(route('admin.associations.confirm', $current))->assertSee('₱100.00');
        $this->post(route('admin.associations.confirm', $ended))->assertStatus(422);
        $this->post(route('admin.associations.cancel', $ended))->assertRedirect();
        $this->assertSame('cancelled', $ended->fresh()->status->value);
        $this->post(route('admin.associations.confirm', $current))->assertRedirect();
        $this->assertSame('active', $current->fresh()->status->value);
    }
}
