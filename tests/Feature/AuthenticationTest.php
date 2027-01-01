<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function user(string $role = 'farmer', array $overrides = []): User
    {
        return User::factory()->create($overrides + [
            'role_id' => Role::whereName($role)->sole()->id,
        ]);
    }

    public function test_auth_pages_render_the_shared_layout_and_recovery_links(): void
    {
        foreach (['/login', '/register', '/forgot-password', '/reset-password/sample-token'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('auth-page', false)
                ->assertSee('images/auth/farmer.webp', false)
                ->assertSee('images/auth/farmer.jpg', false)
                ->assertSee(url('/'), false)
                ->assertSee('novalidate', false)
                ->assertDontSee('landing-nav', false);
        }

        $this->get('/login')
            ->assertSee(__('auth.welcome_back'), false)
            ->assertSee(route('password.request'), false)
            ->assertSee(route('register'), false);

        $this->get('/forgot-password')
            ->assertSee(__('auth.forgot_lead'), false)
            ->assertSee(__('auth.send_reset'), false)
            ->assertSee(route('login'), false);

        $this->get('/reset-password/sample-token')
            ->assertSee(__('auth.reset_lead'), false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee(route('login'), false);

        $this->get('/reset-password/sample-token?email=reset.farmer@example.test')
            ->assertOk()
            ->assertSee('value="reset.farmer@example.test"', false);
    }

    public function test_valid_and_invalid_login(): void
    {
        $user = $this->user('farmer', ['email' => 'farmer.login@example.test']);

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->get('/login')->assertSee(__('auth.failed'), false);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/farmer');

        $this->assertAuthenticatedAs($user);
    }

    public function test_farmer_registration_duplicate_email_and_password_confirmation(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'Ana Reyes',
            'email' => 'ana.reyes@example.test',
            'password' => 'secret-test',
            'password_confirmation' => 'different-pass',
        ])->assertRedirect('/register')->assertSessionHasErrors('password');

        $this->get('/register')->assertSee(__('auth.validation.password_confirmed'), false);

        $this->post('/register', [
            'name' => 'Ana Reyes',
            'email' => 'ana.reyes@example.test',
            'password' => 'secret-test',
            'password_confirmation' => 'secret-test',
            'phone' => '09171234567',
        ])->assertRedirect('/farmer');

        $user = User::whereEmail('ana.reyes@example.test')->sole();
        $this->assertSame('farmer', $user->role->name);
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');

        $this->from('/register')->post('/register', [
            'name' => 'Ana Reyes',
            'email' => 'ana.reyes@example.test',
            'password' => 'secret-test',
            'password_confirmation' => 'secret-test',
        ])->assertRedirect('/register')->assertSessionHasErrors('email');

        $this->get('/register')->assertSee(__('auth.validation.email_unique'), false);
        $this->assertSame(1, User::whereEmail('ana.reyes@example.test')->count());
    }

    public function test_forgot_password_reset_and_token_failures(): void
    {
        $user = $this->user('farmer', ['email' => 'reset.farmer@example.test']);
        Notification::fake();

        $this->from('/forgot-password')->post('/forgot-password', [
            'email' => $user->email,
        ])->assertRedirect('/forgot-password')->assertSessionHas('status', __('auth.sent'));

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notice) use ($user) {
            $this->get('/reset-password/'.$notice->token)->assertOk()->assertSee($notice->token, false);

            $this->from('/reset-password/'.$notice->token)->post('/reset-password', [
                'email' => $user->email,
                'token' => 'invalid-token',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])->assertRedirect('/reset-password/'.$notice->token)->assertSessionHasErrors('email');

            $this->get('/reset-password/'.$notice->token)->assertSee(__('auth.invalid'), false);

            $this->post('/reset-password', [
                'email' => $user->email,
                'token' => $notice->token,
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])->assertRedirect('/login');

            $this->assertTrue(Hash::check('new-password', $user->fresh()->password));

            $this->from('/reset-password/'.$notice->token)->post('/reset-password', [
                'email' => $user->email,
                'token' => $notice->token,
                'password' => 'another-password',
                'password_confirmation' => 'another-password',
            ])->assertRedirect('/reset-password/'.$notice->token)->assertSessionHasErrors('email');

            return true;
        });

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'new-password',
        ])->assertRedirect('/farmer');
    }

    public function test_expired_reset_token_is_rejected(): void
    {
        $user = $this->user('farmer', ['email' => 'expired.reset@example.test']);
        $token = Password::broker()->createToken($user);

        $this->travel(61)->minutes();

        $this->from('/reset-password/'.$token)->post('/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect('/reset-password/'.$token)->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_authenticated_users_are_redirected_away_from_guest_auth_pages(): void
    {
        foreach (['farmer' => '/farmer', 'association' => '/association', 'admin' => '/admin'] as $role => $home) {
            $user = $this->user($role);
            $this->actingAs($user);

            foreach (['/login', '/register', '/forgot-password', '/reset-password/sample-token'] as $url) {
                $this->get($url)->assertRedirect($home);
            }

            $this->post('/logout');
        }

        $this->get('/farmer')->assertRedirect('/login');
    }

    public function test_language_switch_updates_all_auth_pages(): void
    {
        foreach (['fil', 'ceb'] as $locale) {
            $this->from('/login')->post('/language', ['locale' => $locale])->assertRedirect('/login');

            $this->get('/login')
                ->assertOk()
                ->assertSee('lang="'.$locale.'"', false)
                ->assertSee(__('auth.welcome_back', [], $locale), false)
                ->assertSee(__('auth.show', [], $locale), false);

            $this->get('/register')
                ->assertOk()
                ->assertSee(__('auth.create_account', [], $locale), false)
                ->assertSee(__('auth.farmers_only', [], $locale), false);

            $this->get('/forgot-password')
                ->assertOk()
                ->assertSee(__('auth.forgot', [], $locale), false)
                ->assertSee(__('auth.send_reset', [], $locale), false);

            $this->get('/reset-password/sample-token')
                ->assertOk()
                ->assertSee(__('auth.reset', [], $locale), false)
                ->assertSee(__('auth.reset_lead', [], $locale), false);
        }
    }

    public function test_localized_inline_validation_messages_are_shown(): void
    {
        $this->from('/login')->post('/language', ['locale' => 'fil'])->assertRedirect('/login');

        $this->from('/login')->post('/login', [
            'email' => 'not-an-email',
            'password' => '',
        ])->assertRedirect('/login')->assertSessionHasErrors(['email', 'password']);

        $this->get('/login')
            ->assertSee(__('auth.validation.email_email', [], 'fil'), false)
            ->assertSee(__('auth.validation.password_required', [], 'fil'), false);

        $this->from('/login')->post('/language', ['locale' => 'ceb'])->assertRedirect('/login');

        $this->from('/login')->post('/login', [
            'email' => 'not-an-email',
            'password' => '',
        ])->assertRedirect('/login')->assertSessionHasErrors(['email', 'password']);

        $this->get('/login')
            ->assertSee(__('auth.validation.email_email', [], 'ceb'), false)
            ->assertSee(__('auth.validation.password_required', [], 'ceb'), false);
    }

    public function test_language_choice_persists_between_landing_and_auth_pages(): void
    {
        $this->from('/')->post('/language', ['locale' => 'fil'])->assertRedirect('/');

        $this->get('/login')
            ->assertOk()
            ->assertSee('lang="fil"', false)
            ->assertSee(__('auth.welcome_back', [], 'fil'), false)
            ->assertSee(__('auth.sign_in', [], 'fil'), false);

        $this->get('/register')->assertSee(__('auth.create_account', [], 'fil'), false);
        $this->get('/forgot-password')->assertSee(__('auth.send_reset', [], 'fil'), false);
        $this->get('/reset-password/sample-token')->assertSee(__('auth.reset_lead', [], 'fil'), false);

        $this->from('/login')->post('/language', ['locale' => 'ceb'])->assertRedirect('/login');

        $this->get('/')
            ->assertOk()
            ->assertSee('lang="ceb"', false)
            ->assertSee(__('landing.hero.display_title', [], 'ceb'), false);
    }

    public function test_logout_returns_to_the_landing_page(): void
    {
        $user = $this->user('farmer');

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/');

        $this->get('/')
            ->assertOk()
            ->assertSee(__('landing.hero.display_title'), false)
            ->assertDontSee('auth-page', false);
    }

    public function test_shared_validation_copy_is_unchanged_for_dashboard_forms(): void
    {
        $user = $this->user('farmer', ['locale' => 'fil']);

        $this->actingAs($user)
            ->from('/farmer/profile')
            ->post('/farmer/profile', ['name' => '', 'phone' => ''])
            ->assertRedirect('/farmer/profile')
            ->assertSessionHasErrors('name');

        $this->actingAs($user)
            ->get('/farmer/profile')
            ->assertOk()
            ->assertSee('lang="fil"', false)
            ->assertSee(__('validation.required', ['attribute' => 'name'], 'fil'), false)
            ->assertDontSee(__('auth.validation.name_required', [], 'fil'), false);
    }

    public function test_built_assets_stay_isolated_by_page(): void
    {
        $this->withVite();

        $landing = $this->get('/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/landing-[^"\']+\.(css|js)/', $landing);
        $this->assertDoesNotMatchRegularExpression('/auth-[^"\']+\.(css|js)/', $landing);
        $this->assertStringNotContainsString('resources/css/app.css', $landing);

        foreach (['/login', '/register', '/forgot-password', '/reset-password/sample-token'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertMatchesRegularExpression('/auth-[^"\']+\.(css|js)/', $html);
            $this->assertDoesNotMatchRegularExpression('/landing-[^"\']+\.(css|js)/', $html);
            $this->assertStringNotContainsString('resources/css/app.css', $html);
            $this->assertStringNotContainsString('resources/js/app.js', $html);
        }
    }
}
