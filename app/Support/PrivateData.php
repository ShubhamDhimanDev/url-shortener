<?php

namespace App\Support;

/**
 * Takes passwords, keys and personal data out of a text about an error, and leaves what explains it.
 */
class PrivateData
{
    private const PATTERNS = [
        // The value in a database message, such as "Duplicate entry 'ann@example.com' for key".
        "/((?:entry|value:?)\s+)'(?:[^'\\\\]|\\\\.)*'/i" => "$1'[hidden]'",
        // The sign-in and the query of an address.
        '#(\b[a-z][a-z0-9+.-]*://)[^\s/@\'"]+@#i'   => '$1',
        '#(\b[a-z][a-z0-9+.-]*://[^\s?\'"]*)\?[^\s\'")]*#i' => '$1?[hidden]',
        '/\b(Bearer|Basic)\s+[\w.~+\/=-]+/i'         => '$1 [hidden]',
        // password=x, "api_key": "x", secret => x
        '/((?:password|passwd|pwd|secret|token|api[_-]?key|authorization|signature)["\']?\s*(?:=>|=|:)\s*)("[^"]*"|\'[^\']*\'|[^\s,;&)}\]]+)/i' => '$1[hidden]',
        '/\b(?:rzp|sk|pk|rk|whsec|gh[a-z]|xox[a-z])_[\w-]{8,}/' => '[hidden]',
        '/[\w.+-]+@[\w-]+(?:\.[\w-]+)+/'             => '[email]',
        '/\b(?:\d{1,3}\.){3}\d{1,3}\b/'              => '[ip]',
        '/(?<![\w:])(?:[0-9a-f]{0,4}:){3,7}[0-9a-f]{1,4}(?![\w:])/i' => '[ip]',
        // Long random texts, such as tokens and hashes.
        '/(?<![A-Za-z0-9+=])(?=[A-Za-z+=]*\d)[A-Za-z0-9+=]{24,}/' => '[hidden]',
    ];

    public static function remove(string $text): string
    {
        $text = str_replace(self::configuredSecrets(), '[hidden]', $text);

        return preg_replace(array_keys(self::PATTERNS), array_values(self::PATTERNS), mb_scrub($text)) ?? '[hidden]';
    }

    /** @return string[] the app's own passwords and keys, whatever they look like */
    private static function configuredSecrets(): array
    {
        $secrets = [];

        $config  = [
           
            'app' => ['key' => config('app.key')], 'database' => config('database.connections'), 'mail' => config('mail.mailers'),
            'payment' => config('payment'), 'services' => config('services'),
        ];

        array_walk_recursive($config, function ($value, $key) use (&$secrets) {
            // Shorter ones would also hide ordinary words.
            if (is_string($value) && strlen($value) >= 8 && preg_match('/password|secret|token|^key$/', (string) $key)) {
                $secrets[] = $value;
            }
        });

        return $secrets;
    }
}
