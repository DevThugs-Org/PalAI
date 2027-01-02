<?php

namespace App\Http\Controllers\Shared;

use App\Models\User;
use App\Services\AccessDestination;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VerificationController
{
    public function notice(Request $request)
    {
        $route = AccessDestination::route($request->user());
        if ($route !== 'verification.notice') {
            return redirect()->route($route);
        }

        return view('auth.verify-email');
    }

    public function access(Request $request)
    {
        $route = AccessDestination::route($request->user());

        return $route === 'account.access' ? response()->view('auth.access', [], 403) : redirect()->route($route);
    }

    public function send(Request $request)
    {
        abort_unless(AccessDestination::route($request->user()) === 'verification.notice', 403);
        $request->user()->sendEmailVerificationNotification();

        return redirect()->route('verification.notice')->with('status', __('auth.sent'))->with('cooldown', time() + 60);
    }

    public function verify(Request $request)
    {
        if (! $request->hasValidSignature() || ! $request->query('expires')) {
            return response()->view('auth.error', ['message' => __('auth.invalid'), 'destination' => 'verification.notice'], 403);
        }
        if (! $request->user()) {
            $request->session()->put('verify.next', encrypt(['id' => (int) $request->route('id'), 'hash' => $request->route('hash'), 'expires' => (int) $request->query('expires')]));

            return redirect()->route('login');
        }
        $verified = app(EmailVerificationRequest::class);
        $user = DB::transaction(function () use ($verified) {
            $user = User::lockForUpdate()->findOrFail($verified->user()->id);
            abort_unless($user->email_verification_required && $user->email === $verified->user()->email, 403);
            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
                DB::afterCommit(fn () => event(new Verified($user)));
            }

            return $user;
        });
        $request->user()->refresh();
        $request->session()->regenerate();

        return AccessDestination::afterLogin($request);
    }
}
