<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetAdminLocale
{
    /**
     * Admin URLs carry no locale prefix: pick the interface language from the browser's
     * Accept-Language header (same rule as the "/" redirect), falling back to the default.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Symfony returns the first entry when nothing matches, so the default goes first.
        $supported = array_values(array_unique([Locale::default()->value, ...Locale::values()]));

        App::setLocale($request->getPreferredLanguage($supported) ?? Locale::default()->value);

        return $next($request);
    }
}
