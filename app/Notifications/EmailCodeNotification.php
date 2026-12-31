<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailCodeNotification extends Notification
{
    public function __construct(public string $code, public string $purpose) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__("auth_api.mail.{$this->purpose}.subject"))
            ->line(__("auth_api.mail.{$this->purpose}.line"))
            ->line($this->code)
            ->line(__('auth_api.mail.expires', ['minutes' => config('lifesync.code_minutes')]));
    }
}
