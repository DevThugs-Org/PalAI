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
            ->assertSee(__('landing.footer.note'), false)
            ->assertSee('Sheath Blight', false)
            ->assertSee('drone', false)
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
            ->assertSee(__('landing.footer.note', [], 'fil'), false);

        $this->from('/')->post('/language', ['locale' => 'ceb'])->assertRedirect('/');
        $this->get('/')
            ->assertOk()
            ->assertSee('lang="ceb"', false)
            ->assertSee(__('landing.hero.display_title', [], 'ceb'), false)
            ->assertSee(__('landing.footer.note', [], 'ceb'), false);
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
            ->assertSee(__('auth.sign_in'), false)
            ->assertSee(__('auth.create_farmer'), false)
            ->assertSee(__('auth.back_home'), false)
            ->assertSee('data-password-toggle', false)
            ->assertSee('auth-page', false)
            ->assertSee(__('landing.tagline'), false)
            ->assertSee(__('landing.hero.title'), false)
            ->assertDontSee('landing-nav', false);

        $this->get('/register')
            ->assertOk()
            ->assertSee(__('auth.create_account'), false)
            ->assertSee(__('auth.create_account_button'), false)
            ->assertSee(__('auth.phone_optional'), false)
            ->assertSee(__('auth.password_hint'), false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('auth-page', false)
            ->assertDontSee('landing-nav', false)
            ->assertDontSee('name="role"', false);
    }
}
