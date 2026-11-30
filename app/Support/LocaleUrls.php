<?php

namespace App\Support;

use App\Enums\Locale;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;

class LocaleUrls
{
    /**
     * Query params the language switcher keeps: catalog filters, sort and page, the compare list and lead context.
     */
    public const SWITCHER_QUERY_KEYS = [
        'size', 'deployment', 'platform', 'vendor', 'industry', 'market', 'priced', 'sort', 'page',
        'p', 'type', 'source', 'product', 'edition', 'q',
    ];

    /**
     * Clean URLs of the current page in every supported locale, keyed by locale code, for hreflang alternates.
     * Query strings (utm, filters) are left out on purpose.
     *
     * @return array<string, string>
     */
    public static function forCurrentRoute(): array
    {
        $route = Route::current();

        // A page rendered from a POST (the lead limit page) has no URL of its own to link to.
        if ($route !== null && ! in_array('GET', $route->methods(), true)) {
            return self::forNamedRoute('contact');
        }

        // Only real URI parameters; Route::view() also stores its defaults in parameters().
        $params = $route ? array_intersect_key($route->parameters(), array_flip($route->parameterNames())) : [];

        return self::forNamedRoute($route?->getName(), $params);
    }

    /**
     * Clean URL of the current page, for a page that passes no canonical of its own. Null when there is no such URL:
     * outside a route, or on a page rendered from a POST (the lead limit page), which must not claim another page.
     */
    public static function canonicalForCurrentRoute(): ?string
    {
        $route = Route::current();

        if ($route === null || ! in_array('GET', $route->methods(), true)) {
            return null;
        }

        return self::forCurrentRoute()[app()->getLocale()] ?? null;
    }

    /**
     * URLs of one named route in every supported locale, keyed by locale code.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, string>
     */
    public static function forNamedRoute(?string $name, array $params = []): array
    {
        $urls = [];

        foreach (Locale::cases() as $locale) {
            $urls[$locale->value] = $name
                ? route($name, [...$params, 'locale' => $locale->value])
                : route('home', ['locale' => $locale->value]);
        }

        return $urls;
    }

    /**
     * URLs for the language switcher: like forCurrentRoute(), but a visitor who changes language keeps
     * the whitelisted params (filters, and the product on the contact page). The compare list goes through its
     * parser, so a junk `p` is not reflected in the links.
     *
     * @return array<string, string>
     */
    public static function forLanguageSwitcher(): array
    {
        $params = Arr::only(request()->query(), self::SWITCHER_QUERY_KEYS);
        $compareSlugs = CompareSlugs::parse($params['p'] ?? null);
        unset($params['p']);

        $query = Arr::query($compareSlugs === [] ? $params : [...$params, 'p' => implode(',', $compareSlugs)]);

        return array_map(
            fn (string $url): string => $query === '' ? $url : $url.'?'.$query,
            self::forCurrentRoute(),
        );
    }
}
