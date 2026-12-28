<?php

namespace App\Http\Controllers;

use App\Jobs\RecordLinkClickJob;
use App\Models\Domain;
use App\Models\Link;
use App\Services\Analytics\BotDetectionService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class RedirectController extends Controller
{
    private const CACHE_TTL = 300; // 5 minutes

    /** Wrong passwords one visitor may enter for one link before they have to wait. */
    private const PASSWORD_ATTEMPTS     = 5;
    private const PASSWORD_WAIT_SECONDS = 900;

    public function __construct(private readonly BotDetectionService $bots) {}

    // ─────────────────────────────────────────────────────────────────────────
    // Public redirect  GET /{shortCode}
    // ─────────────────────────────────────────────────────────────────────────

    public function redirect(Request $request, string $shortCode): \Symfony\Component\HttpFoundation\Response
    {
        $link = $this->findLink($request, $shortCode);

        if ($link->isBlocked()) {
            return $this->blockedPage();
        }

        // 410 Gone — link deactivated
        if (! $link->is_active) {
            abort(410, 'This link has been deactivated.');
        }

        // 410 Gone — link expired
        if ($link->is_expired) {
            abort(410, 'This link has expired.');
        }

        // An app drawing a preview card gets the owner's title, description and image.
        // Everyone else, search engines included, goes on to the redirect.
        if ($link->hasCustomPreview() && $this->bots->isPreviewFetcher($request->userAgent() ?? '')) {
            if (! $link->is_password_protected) {
                $this->dispatchClickJob($request, $link);
            }

            return response()->view('redirect.preview', ['link' => $link])->header('X-Robots-Tag', 'noindex');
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
    // Public page about a link  GET /{shortCode}/info
    // ─────────────────────────────────────────────────────────────────────────

    public function info(Request $request, string $shortCode): \Illuminate\Contracts\View\View
    {
        $link = $this->findLink($request, $shortCode);

        abort_if(! $link->has_public_page || $link->is_password_protected || $link->isBlocked(), 404);
        abort_unless($link->isAccessible(), 410);

        return view('redirect.info', [
            'link'           => $link,
            'structuredData' => $this->structuredData($link),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Password unlock  POST /{shortCode}/unlock
    // ─────────────────────────────────────────────────────────────────────────

    public function unlock(Request $request, string $shortCode): \Symfony\Component\HttpFoundation\Response
    {
        $request->validate(['password' => ['required', 'string']]);

        $link = $this->findLink($request, $shortCode);

        if ($link->isBlocked()) {
            return $this->blockedPage();
        }

        if (! $link->is_active || $link->is_expired) {
            abort(404);
        }

        $attempts = "link-password:{$link->id}:{$request->ip()}";

        if (RateLimiter::tooManyAttempts($attempts, self::PASSWORD_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($attempts) / 60);

            return back()->withErrors(['password' => 'Too many wrong passwords. Try again in ' . $minutes . ' ' . Str::plural('minute', $minutes) . '.']);
        }

        if (! Hash::check($request->input('password'), $link->password)) {
            RateLimiter::hit($attempts, self::PASSWORD_WAIT_SECONDS);

            return back()->withErrors(['password' => 'Incorrect password. Please try again.']);
        }

        RateLimiter::clear($attempts);

        // Store unlocked state in session for this link
        $request->session()->put("link_unlocked:{$link->id}", true);

        $this->dispatchClickJob($request, $link);

        return $this->buildRedirectResponse($link);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function findLink(Request $request, string $shortCode): Link
    {
        $link = Cache::remember(
            "link:short:{$shortCode}",
            self::CACHE_TTL,
            fn () => Link::with('domain')->where('short_code', $shortCode)->first()
        );

        abort_if(! $link || ! $this->opensOnThisHost($request, $link), 404);

        return $link;
    }

    /**
     * A customer's domain opens only the links made for it, so nobody can pass off their link as
     * that customer's. The site's own address opens every link. A removed domain still counts,
     * because it can keep pointing here.
     */
    private function opensOnThisHost(Request $request, Link $link): bool
    {
        $domainId = Domain::withTrashed()
            ->where('domain', $request->getHost())
            ->where('is_verified', true)
            ->value('id');

        return $domainId === null || $domainId === $link->domain_id;
    }

    /** Never names the destination, so nobody can copy it from here. */
    private function blockedPage(): Response
    {
        return response()->view('redirect.blocked', status: 410)->header('X-Robots-Tag', 'noindex');
    }

    /** schema.org description of the public page. It only repeats what the page shows. */
    private function structuredData(Link $link): array
    {
        $questions = array_map(fn (array $row) => [
            '@type'          => 'Question',
            'name'           => $row['question'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $row['answer']],
        ], $link->questions ?? []);

        return array_filter([
            '@context'           => 'https://schema.org',
            '@type'              => $questions ? ['WebPage', 'FAQPage'] : 'WebPage',
            'url'                => $link->public_page_url,
            'name'               => $link->seo_title,
            'description'        => $link->description,
            'abstract'           => $link->page_summary,
            'primaryImageOfPage' => $link->og_image_url ? ['@type' => 'ImageObject', 'url' => $link->og_image_url] : null,
            'datePublished'      => $link->created_at?->toIso8601String(),
            'dateModified'       => $link->updated_at?->toIso8601String(),
            'mainEntity'         => $questions,
        ]);
    }

    private function buildRedirectResponse(Link $link): \Symfony\Component\HttpFoundation\Response
    {
        $destination = $this->appendUtmParams($link);

        // If the link has meta pixel or Google tag enabled (and plan supports it),
        // we render a tiny HTML interstitial that fires the trackers before
        // performing a JS redirect — a plain redirect would leave before they load.
        if ($link->meta_pixel_id || $link->google_tag_id) {
            return response($this->buildTrackingHtml($link, $destination), 200)
                ->header('Content-Type', 'text/html');
        }

        // Temporary (302) and not permanent: browsers remember a 301, so repeat clicks would
        // skip us, go uncounted, and miss later changes to the link.
        return redirect()->away($destination, 302);
    }

    private function appendUtmParams(Link $link): string
    {
        $url = $link->destination_url;

        $utms = array_filter([
            'utm_source'   => $link->utm_source,
            'utm_medium'   => $link->utm_medium,
            'utm_campaign' => $link->utm_campaign,
            'utm_term'     => $link->utm_term,
            'utm_content'  => $link->utm_content,
        ]);

        if (empty($utms)) {
            return $url;
        }

        $separator = str_contains($url, '?') ? '&' : '?';

        return $url . $separator . http_build_query($utms);
    }

    private function buildTrackingHtml(Link $link, string $destination): string
    {
        $metaScript   = '';
        $googleScript = '';
        $dest         = htmlspecialchars($destination, ENT_QUOTES, 'UTF-8');

        if ($link->meta_pixel_id) {
            $pixelId    = htmlspecialchars($link->meta_pixel_id, ENT_QUOTES, 'UTF-8');
            $metaScript = <<<HTML
<script>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '{$pixelId}');fbq('track', 'PageView');
</script>
HTML;
        }

        if ($link->google_tag_id) {
            $tagId        = htmlspecialchars($link->google_tag_id, ENT_QUOTES, 'UTF-8');
            $googleScript = <<<HTML
<script async src="https://www.googletagmanager.com/gtag/js?id={$tagId}"></script>
<script>
window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}
gtag('js',new Date());gtag('config','{$tagId}');
</script>
HTML;
        }

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta http-equiv="refresh" content="0;url={$dest}">
{$metaScript}
{$googleScript}
</head>
<body>
<script>window.location.replace("{$dest}");</script>
<p>Redirecting… <a href="{$dest}">Click here</a> if not redirected automatically.</p>
</body>
</html>
HTML;
    }

    private function renderPasswordForm(Link $link): Response
    {
        return response()->view('redirect.password', ['link' => $link], 200);
    }

    private function dispatchClickJob(Request $request, Link $link): void
    {
        $honeypotHeaderName = config('bots.honeypot_header', 'X-Shortener-Bot');

        $utmParams = $request->only([
            'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content',
        ]);

        RecordLinkClickJob::dispatch(
            link:           $link,
            ipAddress:      $request->ip(),
            userAgent:      $request->userAgent() ?? '',
            referrerUrl:    $request->headers->get('referer'),
            utmParams:      $utmParams,
            honeypotHeader: $request->headers->get($honeypotHeaderName),
        );
    }
}
