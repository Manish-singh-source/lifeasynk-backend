<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** An email with one link: password reset, email verification or email change. */
class LinkNotification extends Notification
{
    public function __construct(public string $subject, public string $line, public string $action, public string $url) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->subject)->line($this->line)->action($this->action, $this->url);
    }
}
