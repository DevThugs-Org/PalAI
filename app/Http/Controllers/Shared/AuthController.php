<?php

namespace App\Http\Controllers\Shared;

use App\Domain\Identity\Events\UserSignedIn;
use App\Http\Requests\Shared\ForgotRequest;
use App\Http\Requests\Shared\LoginRequest;
use App\Http\Requests\Shared\RegisterRequest;
use App\Http\Requests\Shared\ResetRequest;
use App\Jobs\SendPasswordResetLink;
use App\Models\User;
use App\Notifications\PasswordChanged;
use App\Services\AccessDestination;
use App\Services\FarmerRegistration;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController
{
    public function register(RegisterRequest $request, FarmerRegistration $registration)
    {
        $registration->create($request->validated());
        $request->session()->forget(['workspace.next', 'verify.next', 'url.intended']);

        return redirect()->route('login')->with('status', __('auth.registered'));
    }

    public function login(LoginRequest $request)
    {
        if (! auth()->attempt($request->safe()->only(['email', 'password']), $request->boolean('remember'))) {
            return redirect()->route('login')->withInput($request->only('email'))->withErrors(['email' => __('auth.failed')]);
        }
        $key = 'login.store'.hash('sha256', $request->validated('email')).$request->ip();
        RateLimiter::clear(md5('login.store'.$key));
        $request->session()->regenerate();
        $user = $request->user();
        app()->setLocale($user->locale);
        event(new UserSignedIn($user->id, $user->id));

        return AccessDestination::afterLogin($request);
    }

    public function logout(Request $request)
    {
        $locale = app()->getLocale();
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('locale', $locale);

        return redirect()->route($request->boolean('signin') ? 'login' : 'home');
    }

    public function forgot(ForgotRequest $request)
    {
        $request->session()->forget(['workspace.next', 'verify.next', 'url.intended']);
        if (config('mail.default') === 'log') {
            abort(503);
        }
        SendPasswordResetLink::dispatch($request->validated('email'));

        return redirect()->route('password.request')->with('status', __('auth.sent'));
    }

    public function reset(ResetRequest $request)
    {
        $status = DB::transaction(function () use ($request) {
            if (! User::whereEmail($request->validated('email'))->lockForUpdate()->first()) {
                return Password::INVALID_TOKEN;
            }

            return Password::reset($request->validated(), function (User $user, string $password) {
                $user->password = $password;
                $user->setRememberToken(Str::random(60));
                $user->save();
                if (config('session.driver') === 'database') {
                    DB::table(config('session.table'))->where('user_id', $user->id)->delete();
                }
                DB::afterCommit(function () use ($user) {
                    event(new PasswordReset($user));
                    if (config('mail.default') !== 'log') {
                        $user->notify((new PasswordChanged)->locale($user->locale));
                    }
                });
            });
        });
        if ($status !== Password::PASSWORD_RESET) {
            return response()->view('auth.error', ['message' => __('auth.invalid'), 'destination' => 'password.request'], 422);
        }
        $request->session()->forget(['workspace.next', 'verify.next', 'url.intended', 'reset.links']);

        return redirect()->route('login')->with('status', __('auth.changed'));
    }
}
