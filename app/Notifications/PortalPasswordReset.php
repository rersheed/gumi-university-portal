<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "Set a new password" email for the student and staff portals. */
class PortalPasswordReset extends Notification
{
    public function __construct(public string $url, public string $portalName, public int $minutes)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Set your {$this->portalName} password | ".config('university.short_name'))
            ->greeting('Hello '.($notifiable->first_name ?? '').',')
            ->line("Someone asked to set a new password for your {$this->portalName} account. If that was you, use the button below.")
            ->action('Set a new password', $this->url)
            ->line("The link works once and expires in {$this->minutes} minutes.")
            ->line('If you did not ask for this, ignore this email. Your password has not changed.');
    }
}
