<?php

namespace App\Support;

use App\Models\Link;

/**
 * The address a short link sends its visitors to, with the link's own UTM tags in it.
 */
class LinkDestination
{
    private const UTM_FIELDS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];

    public static function url(Link $link): string
    {
        $utms = self::utmParams($link);

        if (! $utms) {
            return $link->destination_url;
        }

        // Tags after a "#" never reach the destination's server or its analytics.
        [$address, $fragment] = array_pad(explode('#', $link->destination_url, 2), 2, null);
        [$base, $query]       = array_pad(explode('?', $address, 2), 2, '');

        // The link's tags replace the same tags in the address. The rest of the query stays
        // exactly as it was typed, because some sites are strict about its encoding.
        $parts   = array_filter(
            explode('&', $query),
            fn (string $part) => $part !== '' && ! isset($utms[urldecode(explode('=', $part, 2)[0])])
        );
        $parts[] = http_build_query($utms);

        return $base . '?' . implode('&', $parts) . ($fragment === null ? '' : '#' . $fragment);
    }

    /** @return array<string, string> the UTM tags set on the link */
    public static function utmParams(Link $link): array
    {
        return array_filter($link->only(self::UTM_FIELDS), filled(...));
    }

    /**
     * The UTM tags to record for a click. Tags added to the short address itself describe that
     * one share, so they win over the tags set on the link.
     *
     * @param  array<string, mixed>  $query  the query of the visited short address
     * @return array<string, string>
     */
    public static function clickUtmParams(Link $link, array $query): array
    {
        $visited = array_filter(
            array_intersect_key($query, array_flip(self::UTM_FIELDS)),
            fn (mixed $value) => is_string($value) && $value !== ''
        );

        return $visited + self::utmParams($link);
    }
}
