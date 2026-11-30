<?php

namespace App\Support;

/**
 * The compare list in the URL (`?p=a,b,c`, catalog spec §7.1). The only reader of `p`, so the page and the language
 * switcher agree on what may be echoed. Anything that can not be a slug is dropped here and goes no further.
 */
class CompareSlugs
{
    public const MAX = 3;

    /**
     * The admin slug rule (HasSlug::slugPattern()), with \z so a trailing newline can not pass.
     */
    private const PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*\z/';

    /**
     * products.slug is a varchar(255): anything longer can not be a slug.
     */
    private const MAX_LENGTH = 255;

    /**
     * Slugs in URL order, unique, at most MAX. Only a string counts, so `p[]=x` is absent. Junk is dropped before the
     * limit: it is not a choice of the visitor, so it does not take one of the three places.
     *
     * @return list<string>
     */
    public static function parse(mixed $value): array
    {
        if (! is_string($value)) {
            return [];
        }

        $slugs = array_filter(array_map(trim(...), explode(',', $value)), self::isSlug(...));

        return array_slice(array_values(array_unique($slugs)), 0, self::MAX);
    }

    /**
     * The compare page for these slugs; with none, the bare page. Slugs need no encoding, and the comma stays readable
     * in a shared link.
     *
     * @param  list<string>  $slugs
     */
    public static function url(array $slugs): string
    {
        return $slugs === [] ? route('compare') : route('compare').'?p='.implode(',', $slugs);
    }

    private static function isSlug(string $value): bool
    {
        return strlen($value) <= self::MAX_LENGTH && preg_match(self::PATTERN, $value) === 1;
    }
}
