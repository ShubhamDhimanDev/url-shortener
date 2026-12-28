<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\StoreSupportTicketRequest;
use App\Models\Link;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\Support\TicketNeedsAnswerNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function index(Request $request): View
    {
        return view('app.support.index', [
            'tickets' => $this->tickets($request)->latest('updated_at')->paginate(15),
        ]);
    }

    public function create(Request $request): View
    {
        // Pages about a blocked link or website pass its address, so the form starts filled in.
        $url = $request->query('url');
        $url = is_string($url) ? $url : null;

        return view('app.support.create', ['topics' => SupportTicket::TOPICS, 'url' => $url]);
    }

    public function store(StoreSupportTicketRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $url  = $data['topic'] === 'blocked' ? $data['url'] : null;
        $link = $url ? $this->findShortLink($url, $user) : null;

        $sameTicket = $url === null ? null : $this->tickets($request)
            ->where('status', '!=', SupportTicket::CLOSED)
            ->where(fn ($query) => $link ? $query->where('link_id', $link->id) : $query->whereNull('link_id')->where('url', $url))
            ->first();

        if ($sameTicket) {
            return redirect()->route('app.support.show', $sameTicket)
                ->with('info', 'You already have a ticket about this. Add anything new to it below.');
        }

        $ticket = DB::transaction(function () use ($data, $user, $url, $link) {
            $ticket = SupportTicket::create([
                'user_id' => $user->id,
                'link_id' => $link?->id,
                'topic'   => $data['topic'],
                'subject' => $data['subject'],
                'url'     => $link?->destination_url ?? $url,
            ]);
            $ticket->addMessage($user, $data['message'], isStaff: false, status: SupportTicket::OPEN);

            return $ticket;
        });

        $this->notifyAdmins($ticket);

        return redirect()->route('app.support.show', $ticket)
            ->with('success', 'Your ticket is sent. We will answer you here.');
    }

    public function show(Request $request, string $ulid): View
    {
        $ticket = $this->tickets($request)->where('ulid', $ulid)->with(['link.domain', 'messages'])->firstOrFail();

        return view('app.support.show', compact('ticket'));
    }

    public function reply(Request $request, string $ulid): RedirectResponse
    {
        $ticket = $this->tickets($request)->where('ulid', $ulid)->firstOrFail();
        $data   = $request->validate(['message' => ['required', 'string', 'max:5000']]);

        // One email is enough while the ticket is already waiting for an answer.
        $wasWaiting = $ticket->status === SupportTicket::OPEN;

        $ticket->addMessage($request->user(), $data['message'], isStaff: false, status: SupportTicket::OPEN);

        if (! $wasWaiting) {
            $this->notifyAdmins($ticket);
        }

        return back()->with('success', 'Your reply is sent.');
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function tickets(Request $request)
    {
        return SupportTicket::query()->where('user_id', $request->user()->id);
    }

    /** The customer's own link behind a pasted short address, or null for any other address. */
    private function findShortLink(string $url, User $user): ?Link
    {
        $link = Link::with('domain')->where('short_code', trim((string) parse_url($url, PHP_URL_PATH), '/'))->first();
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        $isItsAddress = $link && in_array($host, [
            strtolower((string) parse_url($link->short_url, PHP_URL_HOST)),
            request()->getHost(),
        ], true);

        return $isItsAddress && $user->can('view', $link) ? $link : null;
    }

    private function notifyAdmins(SupportTicket $ticket): void
    {
        Notification::send(User::role('super_admin')->get(), new TicketNeedsAnswerNotification($ticket));
    }
}
