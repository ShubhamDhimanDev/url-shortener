<?php

namespace App\Http\Controllers;

use App\Support\LinkDestination;
use App\Jobs\RecordLinkClickJob;
use App\Models\Link;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class RedirectController extends Controller
{
    private const CACHE_TTL = 300; // 5 minutes

    // ─────────────────────────────────────────────────────────────────────────
    // Public redirect  GET /{shortCode}
    // ─────────────────────────────────────────────────────────────────────────

    public function redirect(Request $request, string $shortCode): \Symfony\Component\HttpFoundation\Response
    {
        /** @var Link|null $link */
        $link = Cache::remember(
            "link:short:{$shortCode}",
            self::CACHE_TTL,
            fn () => Link::with('domain')
                ->where('short_code', $shortCode)
                ->whereNull('deleted_at')
                ->first()
        );

        // 404 — link not found or soft-deleted
        if (! $link) {
            abort(404);
        }

        // 410 Gone — link deactivated
        if (! $link->is_active) {
            abort(410, 'This link has been deactivated.');
        }

        // 410 Gone — link expired
        if ($link->is_expired) {
            abort(410, 'This link has expired.');
        }

        // 403 — password-protected: show unlock form
        if ($link->is_password_protected) {
            return $this->renderPasswordForm($link);
        }

        // Dispatch async click recording — never blocks the redirect
        $this->dispatchClickJob($request, $link);

        // Build the redirect response, optionally injecting tracking snippets
        return $this->buildRedirectResponse($link);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Password unlock  POST /{shortCode}/unlock
    // ─────────────────────────────────────────────────────────────────────────

    public function unlock(Request $request, string $shortCode): \Symfony\Component\HttpFoundation\Response
    {
        $request->validate(['password' => ['required', 'string']]);

        /** @var Link|null $link */
        $link = Cache::remember(
            "link:short:{$shortCode}",
            self::CACHE_TTL,
            fn () => Link::where('short_code', $shortCode)
                ->whereNull('deleted_at')
                ->first()
        );

        if (! $link || ! $link->is_active || $link->is_expired) {
            abort(404);
        }

        if (! Hash::check($request->input('password'), $link->password)) {
            return back()->withErrors(['password' => 'Incorrect password. Please try again.']);
        }

        // Store unlocked state in session for this link
        $request->session()->put("link_unlocked:{$link->id}", true);

        $this->dispatchClickJob($request, $link);

        return $this->buildRedirectResponse($link);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function buildRedirectResponse(Link $link): \Symfony\Component\HttpFoundation\Response
    {
        $destination = LinkDestination::url($link);

        // If the link has meta pixel or Google tag enabled (and plan supports it),
        // we render a tiny HTML interstitial that fires the trackers before
        // performing a JS redirect — a plain redirect would leave before they load.
        if ($link->meta_pixel_id || $link->google_tag_id) {
            return response()->view('redirect.tracking', ['link' => $link, 'destination' => $destination]);
        }

        // Temporary (302) and not permanent: browsers remember a 301, so repeat clicks would
        // skip us, go uncounted, and miss later changes to the link.
        return redirect()->away($destination, 302);
    }

    private function renderPasswordForm(Link $link): Response
    {
        return response()->view('redirect.password', ['link' => $link], 200);
    }

    private function dispatchClickJob(Request $request, Link $link): void
    {
        $honeypotHeaderName = config('bots.honeypot_header', 'X-Shortener-Bot');

        RecordLinkClickJob::dispatch(
            link:           $link,
            ipAddress:      $request->ip(),
            userAgent:      $request->userAgent() ?? '',
            referrerUrl:    $request->headers->get('referer'),
            utmParams:      LinkDestination::clickUtmParams($link, $request->query()),
            honeypotHeader: $request->headers->get($honeypotHeaderName),
        );
    }
}
