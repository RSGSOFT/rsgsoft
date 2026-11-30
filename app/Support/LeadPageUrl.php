<?php

namespace App\Support;

/**
 * The page a lead form was sent from. The Referer header is visitor input, so it is used only when it points back
 * to this site; otherwise the contact page stands in.
 */
class LeadPageUrl
{
    private const MAX_LENGTH = 2048;

    private const FORM_ANCHOR = 'lead-form';

    public static function previous(): string
    {
        // Not url()->previous(): it turns a junk Referer into a path on this site, which would pass the host check.
        $url = request()->headers->get('referer') ?: request()->session()->previousUrl();

        return is_string($url) && self::isOwnPage($url) ? mb_substr($url, 0, self::MAX_LENGTH) : route('contact');
    }

    /**
     * Where the visitor returns to after sending the form: the same page, scrolled to the form.
     */
    public static function backToForm(): string
    {
        return strtok(self::previous(), '#').'#'.self::FORM_ANCHOR;
    }

    private static function isOwnPage(string $url): bool
    {
        // Browsers read a backslash as a slash, parse_url() does not, so the two can disagree about the host.
        if (! mb_check_encoding($url, 'UTF-8') || str_contains($url, '\\') || SafeUrl::http($url) === null) {
            return false;
        }

        return strcasecmp((string) parse_url($url, PHP_URL_HOST), request()->getHost()) === 0;
    }
}
