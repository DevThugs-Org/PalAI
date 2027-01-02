<?php

namespace App\Jobs;

use App\Models\User;
use App\Notifications\ResetAccountPassword;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

class SendPasswordResetLink implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    private int $deadline;

    public function __construct(private string $email)
    {
        $this->deadline = time() + 300;
    }

    public function handle(): void
    {
        if (time() > $this->deadline || config('mail.default') === 'log') {
            return;
        }
        DB::transaction(function () {
            if (! User::whereEmail($this->email)->lockForUpdate()->first()?->routeNotificationForMail()) {
                return;
            }
            Password::sendResetLink(['email' => $this->email], function ($user, $token) {
                DB::afterCommit(function () use ($user, $token) {
                    $user->notify((new ResetAccountPassword($token))->locale($user->locale));
                    event(new PasswordResetLinkSent($user));
                });
            });
        });
    }
}
