<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyAccountEmail extends VerifyEmail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function toMail($notifiable)
    {
        return (new MailMessage)->subject(__('auth.verify'))->greeting(__('auth.verify'))->line(__('auth.verifyText'))->action(__('auth.verify'), $this->verificationUrl($notifiable))->salutation('PalAI');
    }
}
