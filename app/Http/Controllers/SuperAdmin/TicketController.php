<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Actions\Support\AnswerTicketAction;
use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        return view('super-admin.tickets.index', [
            'tickets' => SupportTicket::with(['user', 'link'])
                ->adminList($request->input('status'))
                ->paginate(25)
                ->withQueryString(),
        ]);
    }

    public function show(SupportTicket $ticket): View
    {
        $ticket->load(['user', 'link.domain', 'messages.user']);

        return view('super-admin.tickets.show', compact('ticket'));
    }

    public function reply(Request $request, SupportTicket $ticket, AnswerTicketAction $answerTicket): RedirectResponse
    {
        $data = $request->validate([
            'message' => [Rule::requiredIf(! $request->boolean('close')), 'nullable', 'string', 'max:5000'],
            'close'   => ['boolean'],
        ], ['message.required' => 'Please write a reply.']);

        $close = $request->boolean('close');
        $answerTicket->reply($ticket, $request->user(), $data['message'] ?? null, $close);

        return back()->with('success', $close ? 'Ticket closed.' : 'Reply sent.');
    }

    /** Lifts every block on the ticket's link or website, tells the customer and closes the ticket. */
    public function allow(Request $request, SupportTicket $ticket, AnswerTicketAction $answerTicket): RedirectResponse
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

        $answerTicket->allow($ticket, $request->user(), $data['message'] ?? null);

        return back()->with('success', 'Allowed. The customer has been told and the ticket is closed.');
    }
}
