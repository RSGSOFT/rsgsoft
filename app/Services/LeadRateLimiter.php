<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * At most 5 saved leads per IP per hour. Only saved leads count, so a visitor who fixes typos is never locked out.
 */
class LeadRateLimiter
{
    private const MAX_LEADS = 5;

    private const DECAY_SECONDS = 3600;

    public function isExhausted(Request $request): bool
    {
        return RateLimiter::tooManyAttempts($this->key($request), self::MAX_LEADS);
    }

    public function secondsLeft(Request $request): int
    {
        return RateLimiter::availableIn($this->key($request));
    }

    public function recordSavedLead(Request $request): void
    {
        RateLimiter::hit($this->key($request), self::DECAY_SECONDS);
    }

    private function key(Request $request): string
    {
        return 'lead:'.sha1((string) $request->ip());
    }
}
