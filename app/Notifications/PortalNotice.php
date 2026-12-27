<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * One email to an applicant or student about a step in their journey (account, payment, submission,
 * screening decision, acceptance, matric number). Built by App\Services\Notifier.
 */
class PortalNotice extends Notification
{
    use Queueable;

    /**
     * @param  string  $event  machine name, e.g. "payment_received", kept for tests and logs
     * @param  array<int, string>  $lines
     * @param  array<int, array{0: string, 1: string}>  $facts  label/value pairs shown as a list
     */
    public function __construct(
        public string $event,
        public string $subject,
        public array $lines,
        public array $facts = [],
        public ?string $actionText = null,
        public ?string $actionUrl = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return filled($notifiable->routeNotificationFor('mail', $this)) ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $institute = config('university.institute').', '.config('university.name');
        $mail = (new MailMessage)
            ->subject("{$this->subject} | ".config('university.short_name'))
            ->greeting('Dear '.($notifiable->first_name ?? 'applicant').',');

        foreach ($this->lines as $line) {
            $mail->line($line);
        }
        foreach ($this->facts as [$label, $value]) {
            $mail->line("**{$label}:** {$value}");
        }
        if ($this->actionText && $this->actionUrl) {
            $mail->action($this->actionText, $this->actionUrl);
        }

        return $mail
            ->line('If you did not expect this email, contact us at '.config('university.email').'.')
            ->salutation("Regards,\n{$institute}");
    }
}
