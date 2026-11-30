<?php

namespace App\Support;

/**
 * Second check for stored links before they reach a visitor. The admin validates them at save, but a redirect or an
 * href must not depend on that alone: rows can also come from seeders, imports or old data.
 */
class SafeUrl
{
    /**
     * The URL when it is an absolute http or https link with a host, otherwise null.
     */
    public static function http(?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '' || preg_match('/[\x00-\x20\x7F]/', $url) === 1) {
            return null;
        }

        $parts = parse_url($url);

        if (! is_array($parts) || blank($parts['host'] ?? null)) {
            return null;
        }

        return in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) ? $url : null;
    }
}
