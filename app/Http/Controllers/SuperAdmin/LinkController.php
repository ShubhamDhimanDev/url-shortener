<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Link;
use App\Models\Setting;
use App\Services\SpamDetectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LinkController extends Controller
{
    public function __construct(private readonly SpamDetectionService $spam) {}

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
            'blocklist' => $this->spam->blocklist(),
        ]);
    }

    public function toggleBlocked(Link $link): RedirectResponse
    {
        $link->update(['is_spam_detected' => ! $link->is_spam_detected]);

        return back()->with('success', $link->is_spam_detected
            ? "/{$link->short_code} is blocked."
            : "/{$link->short_code} is no longer blocked.");
    }

    public function updateBlocklist(Request $request): RedirectResponse
    {
        $data = $request->validate(['blocklist' => ['nullable', 'string', 'max:65535']]);

        Setting::updateOrCreate(
            ['group' => 'spam', 'key' => 'blocklist'],
            ['value' => implode("\n", $this->spam->parseBlocklist($data['blocklist'] ?? '')), 'cast' => 'text'],
        );
        setting_forget('spam.blocklist');

        return back()->with('success', 'Blocked websites saved.');
    }
}
