<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/** Looks up websites on Google's lists of dangerous sites. Off while no key is set. */
class WebRiskService
{
    private const ENDPOINT = 'https://webrisk.googleapis.com/v1/uris:search';

    /** Stays under the 100,000 lookups a month that Google gives for free. */
    private const DAILY_LOOKUPS = 3000;

    public function isEnabled(): bool
    {
        return filled(config('services.web_risk.key'));
    }

    /**
     * The kind of threat Google lists the URL for, or null. When Google cannot be asked, the
     * answer is null, so that an outage or a wrong key does not stop customers from making links.
     */
    public function findThreat(string $url): ?string
    {
        if (! $this->isEnabled()) {
            return null;
        }

        if (RateLimiter::tooManyAttempts('web-risk', self::DAILY_LOOKUPS)) {
            Log::warning('Web Risk: the daily number of lookups is used up, so a link was not checked.');

            return null;
        }

        RateLimiter::hit('web-risk', 86400);

        // Google wants threatTypes repeated without brackets, which http_build_query cannot do.
        $query = 'threatTypes=MALWARE&threatTypes=SOCIAL_ENGINEERING&threatTypes=UNWANTED_SOFTWARE&uri=' . rawurlencode($url);

        try {
            // The key goes in a header, so it cannot end up in a log together with the address.
            $response = Http::withHeaders(['X-Goog-Api-Key' => config('services.web_risk.key')])
                ->connectTimeout(2)
                ->timeout(3)
                ->get(self::ENDPOINT . '?' . $query);
        } catch (\Illuminate\Http\Client\ConnectionException) {
            Log::warning('Web Risk: no answer from Google, so a link was not checked.');

            return null;
        }

        if ($response->failed()) {
            Log::warning('Web Risk: Google refused the lookup, so a link was not checked.', [
                'status' => $response->status(),
                'reason' => $response->json('error.message'),
            ]);

            return null;
        }

        return $response->json('threat.threatTypes.0');
    }
}
