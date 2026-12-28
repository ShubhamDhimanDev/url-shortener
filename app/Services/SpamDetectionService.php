<?php

namespace App\Services;

use App\Models\Link;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SpamDetectionService
{
    /** Clicks from a single IP per link within this window are worth a look */
    private const VELOCITY_WINDOW_MINUTES = 60;
    private const VELOCITY_THRESHOLD      = 500;

    /**
     * Report unusual traffic on a link after a new click.
     * This is called inside the queued RecordClickAction — non-blocking.
     *
     * It only writes to the log. A marked link stops opening, so marking it for its
     * traffic would let anyone take down a link by reloading it.
     */
    public function inspect(Link $link, string $ipAddress): void
    {
        $count = DB::table('link_clicks')
            ->where('link_id', $link->id)
            ->where('ip_address', $ipAddress)
            ->where('clicked_at', '>=', now()->subMinutes(self::VELOCITY_WINDOW_MINUTES))
            ->count();

        // Exactly the threshold, so that a burst is logged once and not on every click.
        if ($count === self::VELOCITY_THRESHOLD) {
            Log::notice('Unusual number of clicks from one address', [
                'link_id'    => $link->id,
                'short_code' => $link->short_code,
            ]);
        }
    }

    /** Whether the URL is on a blocked website or one of its subdomains. */
    public function isBlocklistedDestination(string $url): bool
    {
        $host = rtrim(strtolower((string) parse_url($url, PHP_URL_HOST)), '.');

        foreach ($this->blocklist() as $blocked) {
            if ($host === $blocked || str_ends_with($host, '.' . $blocked)) {
                return true;
            }
        }

        return false;
    }

    /** @return string[] */
    public function blocklist(): array
    {
        return $this->parseBlocklist((string) setting('spam.blocklist', ''));
    }

    /**
     * Turns what an admin typed, one website per line, into plain domains.
     * A pasted address such as "https://www.bad.example/page" becomes "bad.example".
     *
     * @return string[]
     */
    public function parseBlocklist(string $text): array
    {
        return collect(preg_split('/[\s,]+/', strtolower($text), flags: PREG_SPLIT_NO_EMPTY))
            ->map(fn (string $line) => (string) parse_url(str_contains($line, '://') ? $line : "http://{$line}", PHP_URL_HOST))
            ->map(fn (string $host) => preg_replace('/^(\*\.|www\.)/', '', trim($host, '.')))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
