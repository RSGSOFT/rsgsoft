<?php

namespace App\Http\Middleware;

use App\Services\LeadRateLimiter;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Must run after SetLocale: the answer is in the visitor's language.
 */
class EnsureLeadRateLimit
{
    public function __construct(private LeadRateLimiter $limiter) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->limiter->isExhausted($request)) {
            return $next($request);
        }

        $headers = ['Retry-After' => $this->limiter->secondsLeft($request)];

        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => __('leads.limit.message')], 429, $headers);
        }

        return response()->view('pages.lead-limited', [], 429, $headers);
    }
}
