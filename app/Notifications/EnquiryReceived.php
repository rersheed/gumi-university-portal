<?php

namespace App\Notifications;

use App\Models\Enquiry;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the admissions office that someone sent a question from the public Contact page. */
class EnquiryReceived extends Notification
{
    public function __construct(public Enquiry $enquiry)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $e = $this->enquiry;

        return (new MailMessage)
            ->subject('New enquiry: '.(Enquiry::TOPICS[$e->topic] ?? $e->topic).' | '.config('university.short_name'))
            ->replyTo($e->email, $e->name)
            ->greeting('New enquiry from the website')
            ->line("**From:** {$e->name} ({$e->email})")
            ->line($e->jamb_reg_no ? "**JAMB reg. no.:** {$e->jamb_reg_no}" : '')
            ->line('**Topic:** '.(Enquiry::TOPICS[$e->topic] ?? $e->topic))
            ->line($e->message)
            ->action('Open the enquiries inbox', url('/staff/website/enquiries'))
            ->line('Reply to this email to answer them directly, then mark the enquiry answered in the inbox.');
    }
}
