<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetAccountPassword extends ResetPassword
{
    public function toMail($notifiable)
    {
        return (new MailMessage)->subject(__('auth.reset'))->greeting(__('auth.reset'))->line(__('auth.link'))->action(__('auth.reset'), $this->resetUrl($notifiable))->salutation('PalAI');
    }
}
