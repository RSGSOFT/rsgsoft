<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Remembers the campaign a visitor came from, so a lead sent later can be attributed to it. A visit with UTM params
 * replaces what was stored; a visit without them leaves it alone.
 */
class CaptureUtm
{
    private const KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];

    private const MAX_LENGTH = 100;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET')) {
            $utm = $this->utmFrom($request);

            if ($utm !== []) {
                $request->session()->put('lead_utm', $utm);
            }
        }

        return $next($request);
    }

    /**
     * Invalid UTF-8 is skipped: it could not be saved in the JSON column later.
     *
     * @return array<string, string>
     */
    private function utmFrom(Request $request): array
    {
        $utm = [];

        foreach (self::KEYS as $key) {
            $value = $request->query($key);

            if (! is_string($value) || ! mb_check_encoding($value, 'UTF-8')) {
                continue;
            }

            $value = mb_substr(trim((string) preg_replace('/\p{Cc}/u', '', $value)), 0, self::MAX_LENGTH);

            if ($value !== '') {
                $utm[$key] = $value;
            }
        }

        return $utm;
    }
}
