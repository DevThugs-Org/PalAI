<?php

namespace App\Http\Controllers\Shared;

use App\Domain\Identity\Events\UserSignedIn;
use App\Http\Requests\Shared\ForgotRequest;
use App\Http\Requests\Shared\LoginRequest;
use App\Http\Requests\Shared\RegisterRequest;
use App\Http\Requests\Shared\ResetRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController
{
    public function register(RegisterRequest $request)
    {
        $user = new User($request->validated() + ['locale' => app()->getLocale()]);
        $user->role()->associate(Role::whereName('farmer')->firstOrFail());
        $user->save();
        auth()->login($user);

        return $this->signedIn($request);
    }

    public function login(LoginRequest $request)
    {
        if (! auth()->attempt($request->validated())) {
            return back()->withErrors(['email' => __('auth.failed')]);
        }

        return $this->signedIn($request);
    }

    private function signedIn(Request $request)
    {
        $request->session()->regenerate();
        $user = $request->user();
        event(new UserSignedIn($user->id, $user->id));

        return redirect()->route($user->role->name.'.dashboard');
    }

    public function logout(Request $request)
    {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function forgot(ForgotRequest $request)
    {
        Password::sendResetLink($request->validated());

        return back()->with('status', __('auth.sent'));
    }

    public function reset(ResetRequest $request)
    {
        $status = Password::reset($request->validated(), function (User $user, string $password) {
            $user->password = $password;
            $user->setRememberToken(Str::random(60));
            $user->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET ? redirect()->route('login') : back()->withErrors(['email' => __('auth.invalid')]);
    }
}
