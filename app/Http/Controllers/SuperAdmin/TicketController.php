<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Notifications\Support\TicketAnsweredNotification;
use App\Services\SpamDetectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $query = SupportTicket::with(['user', 'link']);

        if (in_array($request->input('status'), [SupportTicket::OPEN, SupportTicket::ANSWERED, SupportTicket::CLOSED], true)) {
            $query->where('status', $request->input('status'));
        }

        return view('super-admin.tickets.index', [
            // Tickets that wait for an answer come first.
            'tickets' => $query->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [SupportTicket::OPEN])
                ->latest('updated_at')
                ->paginate(25)
                ->withQueryString(),
        ]);
    }

    public function show(SupportTicket $ticket): View
    {
        $ticket->load(['user', 'link.domain', 'messages.user']);

        return view('super-admin.tickets.show', compact('ticket'));
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'message' => [Rule::requiredIf(! $request->boolean('close')), 'nullable', 'string', 'max:5000'],
            'close'   => ['boolean'],
        ], ['message.required' => 'Please write a reply.']);

        $close  = $request->boolean('close');
        $status = $close ? SupportTicket::CLOSED : SupportTicket::ANSWERED;

        if (filled($data['message'] ?? null)) {
            $this->answer($request, $ticket, $data['message'], $status);
        } else {
            $ticket->update(['status' => $status]);
        }

        return back()->with('success', $close ? 'Ticket closed.' : 'Reply sent.');
    }

    /** Lifts every block on the ticket's link or website, tells the customer and closes the ticket. */
    public function allow(Request $request, SupportTicket $ticket, SpamDetectionService $spam): RedirectResponse
    {
        $data = $request->validate([
            'address' => ['required', 'string'],
            'message' => ['nullable', 'string', 'max:5000'],
        ]);

        // The customer can edit the link while an admin is looking at the ticket.
        if ($data['address'] !== $ticket->address()) {
            return back()->with('error', 'The customer changed where this link goes. Check the new address below before you allow it.');
        }

        if (! $ticket->isBlocked()) {
            return back()->with('info', 'This is no longer blocked, so there was nothing to allow.');
        }

        if ($ticket->isWebsiteBlocked()) {
            $spam->allowWebsite($ticket->address());
        }

        if ($ticket->link?->is_spam_detected) {
            $ticket->link->update(['is_spam_detected' => false]);
        }

        $this->answer($request, $ticket, $data['message'] ?? $this->defaultAnswer($ticket), SupportTicket::CLOSED);

        return back()->with('success', 'Allowed. The customer has been told and the ticket is closed.');
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function answer(Request $request, SupportTicket $ticket, string $body, string $status): void
    {
        $ticket->addMessage($request->user(), $body, isStaff: true, status: $status);
        $ticket->user?->notify(new TicketAnsweredNotification($ticket));
    }

    private function defaultAnswer(SupportTicket $ticket): string
    {
        return $ticket->link
            ? 'We checked your link and removed the block. Sorry for the trouble.'
            : 'We checked this website and removed the block, so you can make links to it now. Sorry for the trouble.';
    }
}
