<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountAlreadyExists extends Notification
{
    /**
     * @return list<string>
     */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->subject(__('You already have an account'))
            ->line(__('Someone tried to create an account with this email address, but you already have one.'))
            ->line(__('If it was you, log in as usual. If you do not remember your password, you can choose a new one.'))
            ->action(__('Reset Password'), route('password.request'))
            ->line(__('If it was not you, no further action is required.'));
    }
}
