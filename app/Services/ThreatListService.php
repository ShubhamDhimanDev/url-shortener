<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * A local copy of HaGeZi's threat list: websites known for phishing, malware or scams.
 * https://github.com/hagezi/dns-blocklists (GPL-3.0, commercial use allowed)
 *
 * The copy is one sorted text file, searched on disk, so a click neither loads
 * the 260,000 names nor asks another server.
 */
class ThreatListService
{
    private const SOURCE = 'https://raw.githubusercontent.com/hagezi/dns-blocklists/main/wildcard/tif.medium-onlydomains.txt';

    /** A shorter download is broken, and must not replace a good copy. */
    private const MINIMUM_DOMAINS = 50_000;

    /**
     * Download the list and replace the copy.
     *
     * @return int  the number of websites on it
     *
     * @throws \RuntimeException  when the download fails; the old copy stays
     */
    public function update(): int
    {
        $response = Http::connectTimeout(10)->timeout(120)->retry(3, 5000, throw: false)->get(self::SOURCE);

        if ($response->failed()) {
            throw new \RuntimeException("The threat list could not be downloaded (status {$response->status()}).");
        }

        preg_match_all('/^[a-z0-9_-]+(?:\.[a-z0-9_-]+)+$/m', str_replace("\r", '', $response->body()), $matches);

        $domains = array_unique($matches[0]);
        sort($domains, SORT_STRING);

        if (count($domains) < self::MINIMUM_DOMAINS) {
            throw new \RuntimeException('The downloaded threat list is incomplete, so the old copy stays.');
        }

        // Written next to the old copy and then renamed, so a lookup never sees half a file.
        $temporary = $this->path() . '.new';

        if (file_put_contents($temporary, implode("\n", $domains) . "\n") === false || ! rename($temporary, $this->path())) {
            throw new \RuntimeException('The threat list could not be saved.');
        }

        return count($domains);
    }

    public function updatedAt(): ?\Illuminate\Support\Carbon
    {
        clearstatcache(true, $this->path());

        return is_file($this->path()) ? now()->setTimestamp(filemtime($this->path())) : null;
    }

    /** Whether the host, or a website it is a subdomain of, is on the list. */
    public function contains(string $host): bool
    {
        if (! is_file($this->path()) || ! $file = fopen($this->path(), 'r')) {
            return false;
        }

        try {
            $labels = explode('.', $host);

            for ($i = 0; $i < count($labels) - 1; $i++) {
                if ($this->search($file, implode('.', array_slice($labels, $i)))) {
                    return true;
                }
            }

            return false;
        } finally {
            fclose($file);
        }
    }

    public function path(): string
    {
        return storage_path('app/private/threat-list.txt');
    }

    /**
     * Binary search for a whole line. $low is always the start of a line.
     *
     * @param  resource  $file
     */
    private function search($file, string $domain): bool
    {
        $low  = 0;
        $high = fstat($file)['size'];

        while ($low < $high) {
            $middle = intdiv($low + $high, 2);

            // Go to the first line that starts at or after the middle.
            fseek($file, max($middle - 1, 0));
            if ($middle > 0) {
                fgets($file);
            }
            $start = ftell($file);

            // No line starts in the upper half, so only the lower half is left.
            if ($start >= $high) {
                $high = $middle;
                continue;
            }

            $order = strcmp($domain, rtrim((string) fgets($file), "\n"));

            if ($order === 0) {
                return true;
            }

            if ($order < 0) {
                $high = $middle;
            } else {
                $low = ftell($file);
            }
        }

        return false;
    }
}
