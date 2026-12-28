<?php

namespace App\Notifications\Support;

use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to all super-admin users when a support ticket starts waiting for an answer.
 */
class TicketNeedsAnswerNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly SupportTicket $ticket)
    {
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // The customer's words stay out of the body, which is read as Markdown.
        return (new MailMessage)
            ->subject("Support ticket: {$this->ticket->subject}")
            ->greeting('Hello Admin,')
            ->line('A customer is waiting for an answer to a support ticket.')
            ->line('**Topic:** ' . SupportTicket::TOPICS[$this->ticket->topic])
            ->action('Open the ticket', route('super-admin.tickets.show', $this->ticket))
            ->salutation(config('app.name') . ' Platform');
    }
}
