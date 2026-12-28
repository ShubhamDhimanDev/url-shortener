<?php

namespace App\Actions\Support;

use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\Support\TicketAnsweredNotification;
use App\Services\SpamDetectionService;

/**
 * What a super admin can do with a support ticket.
 */
class AnswerTicketAction
{
    public function __construct(private readonly SpamDetectionService $spam) {}

    /** Sends a reply, or only closes the ticket when there is no message. */
    public function reply(SupportTicket $ticket, User $admin, ?string $message, bool $close): void
    {
        $status = $close ? SupportTicket::CLOSED : SupportTicket::ANSWERED;

        if (filled($message)) {
            $this->answer($ticket, $admin, $message, $status);
        } else {
            $ticket->update(['status' => $status]);
        }
    }

    /** Lifts every block on the ticket's link or website, tells the customer and closes the ticket. */
    public function allow(SupportTicket $ticket, User $admin, ?string $message): void
    {
        if ($ticket->isWebsiteBlocked()) {
            $this->spam->allowWebsite($ticket->address());
        }

        if ($ticket->link?->is_spam_detected) {
            $ticket->link->update(['is_spam_detected' => false]);
        }

        $this->answer($ticket, $admin, $message ?? $this->defaultAnswer($ticket), SupportTicket::CLOSED);
    }

    private function answer(SupportTicket $ticket, User $admin, string $body, string $status): void
    {
        $ticket->addMessage($admin, $body, isStaff: true, status: $status);
        $ticket->user?->notify(new TicketAnsweredNotification($ticket));
    }

    private function defaultAnswer(SupportTicket $ticket): string
    {
        return $ticket->link
            ? 'We checked your link and removed the block. Sorry for the trouble.'
            : 'We checked this website and removed the block, so you can make links to it now. Sorry for the trouble.';
    }
}
