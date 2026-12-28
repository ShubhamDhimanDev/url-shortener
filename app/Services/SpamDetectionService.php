<?php

namespace App\Services;

use App\Models\Link;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SpamDetectionService
{
    public function __construct(private readonly ThreatListService $threats) {}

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

    /**
     * Whether the URL is on a website that an admin blocked or that is on the threat list.
     * Subdomains count too. A website that an admin allowed is never blocked.
     */
    public function isBlocklistedDestination(string $url): bool
    {
        $host = rtrim(strtolower((string) parse_url($url, PHP_URL_HOST)), '.');

        return ! $this->isOneOf($host, $this->websites('allowlist'))
            && ($this->isOneOf($host, $this->websites('blocklist')) || $this->threats->contains($host));
    }

    /**
     * The websites an admin entered on one of the two lists.
     *
     * @param  'blocklist'|'allowlist'  $list
     * @return string[]
     */
    public function websites(string $list): array
    {
        return $this->parseWebsites((string) setting("spam.{$list}", ''));
    }

    /**
     * Replace one of the two lists.
     *
     * @param  'blocklist'|'allowlist'  $list
     * @param  string  $text  one website per line, as an admin typed it
     */
    public function saveWebsites(string $list, string $text): void
    {
        Setting::updateOrCreate(
            ['group' => 'spam', 'key' => $list],
            ['value' => implode("\n", $this->parseWebsites($text)), 'cast' => 'text'],
        );
        setting_forget("spam.{$list}");
    }

    /** Allow the website of a full address or a plain domain, also when an admin blocked it before. */
    public function allowWebsite(string $url): void
    {
        // Only the host, because an address may contain the commas and spaces that separate websites.
        $host    = parse_url(str_contains($url, '://') ? $url : "http://{$url}", PHP_URL_HOST);
        $website = $this->parseWebsites((string) $host);

        $this->saveWebsites('allowlist', implode("\n", [...$this->websites('allowlist'), ...$website]));
        $this->saveWebsites('blocklist', implode("\n", array_diff($this->websites('blocklist'), $website)));
    }

    /** @param  string[]  $websites */
    private function isOneOf(string $host, array $websites): bool
    {
        foreach ($websites as $website) {
            if ($host === $website || str_ends_with($host, '.' . $website)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Turns what an admin typed, one website per line, into plain domains.
     * A pasted address such as "https://www.bad.example/page" becomes "bad.example".
     *
     * @return string[]
     */
    public function parseWebsites(string $text): array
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
