<?php

namespace App\Services;

use App\Exceptions\DangerousDestinationException;
use App\Models\Domain;
use App\Models\Link;
use App\Models\Plan;
use App\Models\User;
use App\Models\Team;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LinkService
{
    public function __construct(
        private readonly SpamDetectionService $spam,
        private readonly WebRiskService $webRisk,
    ) {}

    /**
     * Validate a destination URL: only public http(s) addresses that are not on the blocklist.
     *
     * @throws \InvalidArgumentException
     */
    public function validateDestinationUrl(string $url): void
    {
        $parsed = parse_url($url);

        if (! $parsed || empty($parsed['host']) || ! in_array(strtolower($parsed['scheme'] ?? ''), ['http', 'https'], true)) {
            throw new \InvalidArgumentException('The destination must be a web address that starts with http:// or https://.');
        }

        $host = rtrim(strtolower(trim($parsed['host'], '[]')), '.');
        $isIp = filter_var($host, FILTER_VALIDATE_IP) !== false;

        // Browsers also read "127.1", "2130706433" and "0x7f.1" as IP addresses.
        $isDisguisedIp = ! $isIp && preg_match('/(^|\.)(\d+|0x[0-9a-f]*)$/', $host);
        $isPrivateIp   = $isIp && ! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);

        // "::ffff:127.0.0.1" is an IPv4 address in IPv6 form. No public website is linked that way.
        $isDisguisedIp = $isDisguisedIp || str_starts_with($host, '::ffff:');

        if ($host === 'localhost' || str_ends_with($host, '.localhost') || $isDisguisedIp || $isPrivateIp) {
            throw new \InvalidArgumentException('The destination must be a public website, not a private network address.');
        }

        if ($this->spam->isBlocklistedDestination($url)) {
            throw new \InvalidArgumentException('Links to this website are not allowed because it has been reported as harmful.');
        }
    }

    /**
     * Ask Google whether the destination is dangerous. Separate from validateDestinationUrl(),
     * because each lookup counts, so it should run only once everything else is fine.
     *
     * @throws DangerousDestinationException
     */
    public function checkDestinationIsSafe(string $url): void
    {
        if ($threat = $this->webRisk->findThreat($url)) {
            throw new DangerousDestinationException($threat);
        }
    }

    /**
     * Generate a unique base-62 short code of the given length.
     * Retries on DB collision up to $maxAttempts times.
     *
     * @throws \RuntimeException
     */
    public function generateShortCode(int $length = 6, int $maxAttempts = 10): string
    {
        $alphabet = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';

        for ($i = 0; $i < $maxAttempts; $i++) {
            $code = '';
            for ($j = 0; $j < $length; $j++) {
                $code .= $alphabet[random_int(0, 61)];
            }

            if (! DB::table('links')->where('short_code', $code)->exists()) {
                return $code;
            }
        }

        throw new \RuntimeException('Could not generate a unique short code after ' . $maxAttempts . ' attempts.');
    }

    /**
     * Count how many links a user/team has created in the current calendar month.
     */
    public function monthlyLinkCount(User $user, ?Team $team = null): int
    {
        $query = DB::table('links')
            ->whereNull('deleted_at')
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month);

        if ($team) {
            $query->where('team_id', $team->id);
        } else {
            $query->where('user_id', $user->id)->whereNull('team_id');
        }

        return (int) $query->count();
    }

    /** Saves an uploaded preview image and returns the value for the og_image column. */
    public function storeImage(UploadedFile $file): string
    {
        return $file->store('link-images', 'public')
            ?: throw new \RuntimeException('Could not save the preview image.');
    }

    /** Deletes the link's uploaded preview image. An image on another site is left alone. */
    public function deleteImage(Link $link): void
    {
        if ($link->hasUploadedImage()) {
            Storage::disk('public')->delete($link->og_image);
        }
    }

    /**
     * Resolve and validate a custom domain against the requesting user/team.
     *
     * @throws \InvalidArgumentException
     */
    public function resolveCustomDomain(int $domainId, User $user, ?Team $team = null): Domain
    {
        $query = Domain::query()->where('id', $domainId)->where('is_verified', true)->where('is_active', true);

        if ($team) {
            $query->where('team_id', $team->id);
        } else {
            $query->where('user_id', $user->id)->whereNull('team_id');
        }

        $domain = $query->first();

        if (! $domain) {
            throw new \InvalidArgumentException('The selected domain is not verified or does not belong to you.');
        }

        return $domain;
    }
}
