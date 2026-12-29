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
            ->assertSee('Smarter Rice Farming, From Seed to Harvest.', false)
            ->assertSee('PalAI helps rice farmers monitor crop health, manage farm activities, track expenses, and make informed decisions throughout every growing season.', false)
            ->assertSee('Get Started', false)
            ->assertSee('Explore Features', false)
            ->assertSee(__('landing.showcase.title'), false)
            ->assertSee(__('landing.how.title'), false)
            ->assertSee(__('landing.audiences.title'), false)
            ->assertSee(__('landing.cta.title'), false)
            ->assertSee(__('landing.sample'), false)
            ->assertSee(__('landing.footer.credits'), false)
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false)
            ->assertSee('images/landing/hero-rice-field-1600.jpg', false)
            ->assertDontSee('drone', false)
            ->assertDontSee('Sheath Blight', false)
            ->assertDontSee('Brown Spot', false)
            ->assertDontSee('testimonial', false);
    }

    public function test_landing_page_can_switch_language(): void
    {
        $this->from('/')->post('/language', ['locale' => 'fil'])->assertRedirect('/');
        $this->get('/')
            ->assertOk()
            ->assertSee('lang="fil"', false)
            ->assertSee(__('landing.hero.title', [], 'fil'), false)
            ->assertSee(__('landing.nav.features', [], 'fil'), false)
            ->assertSee(__('landing.footer.credits', [], 'fil'), false);

        $this->from('/')->post('/language', ['locale' => 'ceb'])->assertRedirect('/');
        $this->get('/')
            ->assertOk()
            ->assertSee('lang="ceb"', false)
            ->assertSee(__('landing.hero.title', [], 'ceb'), false)
            ->assertSee(__('landing.footer.credits', [], 'ceb'), false);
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
                ->assertDontSee(__('landing.hero.primary'), false);
            $this->post('/logout');
        }
    }

    public function test_login_and_register_pages_still_use_the_application_layout(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(__('auth.login'), false)
            ->assertDontSee('Smarter Rice Farming, From Seed to Harvest.', false);

        $this->get('/register')
            ->assertOk()
            ->assertSee(__('auth.register'), false)
            ->assertDontSee('landing-nav', false);
    }
}
