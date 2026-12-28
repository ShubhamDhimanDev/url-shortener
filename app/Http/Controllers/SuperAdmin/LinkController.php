<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Link;
use App\Services\SpamDetectionService;
use App\Services\ThreatListService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LinkController extends Controller
{
    public function __construct(
        private readonly SpamDetectionService $spam,
        private readonly ThreatListService $threats,
    ) {}

    public function index(Request $request): View
    {
        $query = Link::with(['user', 'domain']);

        if ($search = $request->input('search')) {
            // A reported link is usually pasted as a whole address, so its last part is tried as the code.
            $code = basename(rtrim($search, '/'));

            $query->where(fn ($q) => $q
                ->where('short_code', $code)
                ->orWhere('destination_url', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($user) => $user->where('email', 'like', "%{$search}%"))
            );
        }

        if ($request->input('status') === 'blocked') {
            $query->where('is_spam_detected', true);
        }

        return view('super-admin.links.index', [
            'links'     => $query->latest()->paginate(25)->withQueryString(),
            'blocklist' => $this->spam->websites('blocklist'),
            'allowlist' => $this->spam->websites('allowlist'),
            'threatListDate' => $this->threats->updatedAt(),
        ]);
    }

    public function toggleBlocked(Link $link): RedirectResponse
    {
        $link->update(['is_spam_detected' => ! $link->is_spam_detected]);

        return back()->with('success', $link->is_spam_detected
            ? "/{$link->short_code} is blocked."
            : "/{$link->short_code} is no longer blocked.");
    }

    /** Saves the websites that are always blocked and those that are always allowed. */
    public function updateWebsites(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'blocklist' => ['nullable', 'string', 'max:65535'],
            'allowlist' => ['nullable', 'string', 'max:65535'],
        ]);

        foreach (['blocklist', 'allowlist'] as $list) {
            $this->spam->saveWebsites($list, $data[$list] ?? '');
        }

        return back()->with('success', 'Websites saved.');
    }
}
