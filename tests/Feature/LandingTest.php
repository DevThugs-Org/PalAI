<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_home_renders_the_public_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(__('landing.hero.display_title'), false)
            ->assertSee(__('landing.hero.text'), false)
            ->assertSee(__('landing.hero.start'), false)
            ->assertSee(__('landing.hero.how'), false)
            ->assertSee(__('landing.about.statement'), false)
            ->assertSee(__('landing.features.items.0.title'), false)
            ->assertSee(__('landing.season.title'), false)
            ->assertSee(__('landing.guidance.title'), false)
            ->assertSee(__('landing.guides.title'), false)
            ->assertSee(__('landing.field.title'), false)
            ->assertSee(__('landing.benefits.title'), false)
            ->assertSee(__('landing.cta.title'), false)
            ->assertSee(__('landing.sample'), false)
            ->assertSee(__('landing.footer.top'), false)
            ->assertDontSee('Prototype. Imagery is illustrative', false)
            ->assertSee('Sheath Blight', false)
            ->assertSee(__('health.leaf_blast'), false)
            ->assertSee('Sample field map', false)
            ->assertDontSee('Drone Field Insights', false)
            ->assertDontSee('Open the live demo', false)
            ->assertDontSee('Follow-up', false)
            ->assertDontSee('Possible Sheath Blight', false)
            ->assertSee('Notes', false)
            ->assertSee('Basic screening is free for farmers.', false)
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false)
            ->assertSee('images/landing/hero-dawn-1376.jpg', false)
            ->assertDontSee('palaii.vercel.app', false)
            ->assertDontSee('cdn.magicpatterns.com', false)
            ->assertDontSee('.pdf', false);
    }

    public function test_landing_page_can_switch_language(): void
    {
        $this->from('/')->post('/language', ['locale' => 'fil'])->assertRedirect('/');
        $this->get('/')
            ->assertOk()
            ->assertSee('lang="fil"', false)
            ->assertSee(__('landing.hero.display_title', [], 'fil'), false)
            ->assertSee(__('landing.nav.features', [], 'fil'), false)
            ->assertSee(__('landing.footer.top', [], 'fil'), false);

        $this->from('/')->post('/language', ['locale' => 'ceb'])->assertRedirect('/');
        $this->get('/')
            ->assertOk()
            ->assertSee('lang="ceb"', false)
            ->assertSee(__('landing.hero.display_title', [], 'ceb'), false)
            ->assertSee(__('landing.footer.top', [], 'ceb'), false);
    }

    public function test_authenticated_visitors_see_role_dashboard_links(): void
    {
        foreach (['farmer' => '/farmer', 'association' => '/association', 'admin' => '/admin'] as $role => $path) {
            $user = User::factory()->create(['role_id' => Role::whereName($role)->sole()->id]);
            $this->actingAs($user)
                ->get('/')
                ->assertOk()
                ->assertSee(__('landing.nav.dashboard'), false)
                ->assertSee(url($path), false)
                ->assertDontSee(__('landing.hero.start'), false);
            $this->post('/logout');
        }
    }

    public function test_login_and_register_pages_use_the_auth_layout(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(__('auth.welcome_back'), false)
            ->assertSee(__('auth.welcome_lead'), false)
            ->assertSee(__('auth.email'), false)
            ->assertSee(__('auth.sign_in'), false)
            ->assertSee(__('auth.forgot'), false)
            ->assertSee(route('password.request'), false)
            ->assertSee(__('auth.create_farmer'), false)
            ->assertSee(__('auth.show'), false)
            ->assertSee('data-password-toggle', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('images/auth/farmer.webp', false)
            ->assertSee('auth-page', false)
            ->assertSee(url('/'), false)
            ->assertDontSee('landing-nav', false)
            ->assertDontSee(__('auth.back_home'), false);

        $this->get('/register')
            ->assertOk()
            ->assertSee(__('auth.create_account'), false)
            ->assertSee(__('auth.create_lead'), false)
            ->assertSee(__('auth.create_account_button'), false)
            ->assertSee(__('auth.phone'), false)
            ->assertSee(__('auth.farmers_only'), false)
            ->assertSee(__('auth.have_account'), false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('autocomplete="new-password"', false)
            ->assertSee('images/auth/farmer.webp', false)
            ->assertSee('auth-page', false)
            ->assertDontSee('landing-nav', false)
            ->assertDontSee('name="role"', false)
            ->assertDontSee(__('auth.phone_optional'), false);
    }
}
