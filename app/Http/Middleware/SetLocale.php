<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Apply the locale from the /{locale} URL prefix.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = Locale::tryFrom((string) $request->route('locale'));

        abort_if($locale === null, 404);

        App::setLocale($locale->value);
        URL::defaults(['locale' => $locale->value]);

        // Controllers don't need the prefix as an argument.
        $request->route()->forgetParameter('locale');

        return $next($request);
    }
}
