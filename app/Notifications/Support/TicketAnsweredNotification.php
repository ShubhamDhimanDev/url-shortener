<?php

namespace App\Notifications\Support;

use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a customer that a super admin answered their support ticket.
 */
class TicketAnsweredNotification extends Notification implements ShouldQueue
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
        return (new MailMessage)
            ->subject("We answered your ticket: {$this->ticket->subject}")
            ->greeting('Hello,')
            ->line('There is a new answer to your support ticket.')
            ->action('Read the answer', route('app.support.show', $this->ticket))
            ->salutation('The ' . config('app.name') . ' Team');
    }
}
