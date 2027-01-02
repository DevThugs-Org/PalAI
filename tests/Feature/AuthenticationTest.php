<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Notifications\ResetAccountPassword;
use App\Notifications\VerifyAccountEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_new_enrollment_and_signed_link(): void
    {
        config(['auth.enroll' => true]);
        Notification::fake();
        $fields = ['email' => 'Grower@example.test', 'name' => 'Grower', 'phone' => '0917 111 2222', 'password' => 'a synthetic long password', 'password_confirmation' => 'a synthetic long password', 'role_id' => 3];
        $this->post('/register', $fields)->assertRedirect('/login');
        $this->assertGuest();
        $user = User::sole();
        $this->assertSame('farmer', $user->role->name);
        $this->assertTrue(Hash::check($fields['password'], $user->password));
        $this->assertSame('+639171112222', $user->phone);
        Notification::assertSentTo($user, VerifyAccountEmail::class);
        $this->post('/register', $fields)->assertRedirect('/login');
        $this->assertDatabaseCount('users', 1);
        $this->post('/login', $fields)->assertRedirect('/email/verify');
        $this->get('/email/verify')->assertOk();
        $this->get('/farmer')->assertRedirect('/email/verify');
        $this->post('/email/verification-notification')->assertRedirect();
        $this->post('/email/verification-notification')->assertStatus(429);
        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->get($link.'x')->assertForbidden();
        $this->get($link)->assertRedirect('/farmer');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_access_holds_and_legacy_accounts(): void
    {
        $user = User::factory()->unverified()->create(['role_id' => Role::whereName('association')->sole()->id]);
        $this->actingAs($user)->get('/association')->assertRedirect('/account/access');
        $this->get('/account/access')->assertForbidden();
        $this->get('/admin')->assertForbidden();
        $this->post('/logout')->assertRedirect('/');
        $legacy = User::factory()->unverified()->create();
        $this->actingAs($legacy)->get('/farmer')->assertOk();
    }

    public function test_return_and_remember(): void
    {
        $user = User::factory()->create(['password' => 'previous example']);
        $this->get('/farmer/profile')->assertRedirect('/login');
        $this->post('/login', ['email' => $user->email, 'password' => 'previous example', 'remember' => 1])->assertRedirect('/farmer/profile')->assertCookie(auth()->guard()->getRecallerName());
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_invalid_reset_and_registration(): void
    {
        $this->post('/reset-password', ['email' => 'test@example.test', 'token' => 'fictional', 'password' => 'bad'])->assertStatus(422);
        $this->assertFalse(session()->hasOldInput('token'));
        $this->post('/register', ['email' => 'foo', 'password' => str_repeat('🍚', 20), 'phone' => 'bad'])->assertSessionHasErrors(['email', 'phone', 'password']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_guest_link_resumes_after_credential_check(): void
    {
        $user = User::factory()->unverified()->create(['password' => 'testing account passphrase', 'email_verification_required' => true]);
        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->get($link)->assertRedirect('/login');
        $login = $this->post('/login', ['email' => $user->email, 'password' => 'testing account passphrase']);
        $this->get($login->headers->get('Location'))->assertRedirect('/farmer');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_reset_replay_and_database_sessions(): void
    {
        config(['session.driver' => 'database']);
        Notification::fake();
        $user = User::factory()->create();
        DB::table('sessions')->insert(['user_id' => $user->id, 'id' => 'former', 'payload' => '', 'last_activity' => time()]);
        $this->post('/forgot-password', ['email' => $user->email])->assertRedirect('/forgot-password');
        $notification = Notification::sent($user, ResetAccountPassword::class)->sole();
        $this->assertStringContainsString('/reset-password/', $notification->toMail($user)->actionUrl);
        $data = ['email' => $user->email, 'password' => 'long synthetic passphrase', 'password_confirmation' => 'long synthetic passphrase', 'token' => $notification->token];
        $this->post('/reset-password', $data)->assertRedirect('/login');
        $this->assertDatabaseMissing('sessions', ['id' => 'former']);
        $this->post('/reset-password',$data)->assertStatus(422);
    }
}
