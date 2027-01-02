<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class AccessDestination
{
    public static function route(User $user): string
    {
        $role = $user->role?->name;
        if (! in_array($role, ['admin', 'association', 'farmer'], true)) {
            return 'account.access';
        }
        if ($user->email_verification_required && ! $user->hasVerifiedEmail()) {
            return 'verification.notice';
        }
        if ($role === 'association' && $user->memberships()->where(['position' => 'officer', 'status' => 'active'])->limit(2)->pluck('id')->count() !== 1) {
            return 'account.access';
        }

        return $role.'.dashboard';
    }

    public static function afterLogin(Request $request)
    {
        $session = $request->session();
        $session->forget('url.intended');
        $route = self::route($request->user());
        if ($route === 'verification.notice') {
            $link = $session->pull('verify.next');
            if ($link) {
                $link = decrypt($link);
            }
            if ($link && $link['expires'] > time() && $link['id'] === $request->user()->id) {
                return redirect()->to(URL::temporarySignedRoute('verification.verify', now()->setTimestamp($link['expires']), ['id' => $link['id'], 'hash' => $link['hash']]));
            }

            return redirect()->route($route);
        }
        $session->forget('verify.next');
        $intent = $session->pull('workspace.next');
        if ($route !== 'account.access' && $intent && $intent['expires'] > time() && ($intent['route'] === 'notifications.index' || str_starts_with($intent['route'], $request->user()->role->name.'.'))) {
            return redirect()->route($intent['route']);
        }

        return redirect()->route($route);
    }
}
