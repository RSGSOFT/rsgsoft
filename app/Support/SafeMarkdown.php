<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Descriptions are entered as plain text with Markdown in the admin. Raw HTML is stripped and unsafe links
 * (javascript:, vbscript:, file:, most data:) lose their target, so the result is safe to print unescaped.
 */
class SafeMarkdown
{
    /**
     * Level of the highest heading when the text sits under a section h2.
     */
    public const SECTION_TOP_HEADING = 3;

    /**
     * Level of the highest heading when the text sits right under the h1, as in the vendor hero.
     */
    public const HERO_TOP_HEADING = 2;

    private const OPTIONS = ['html_input' => 'strip', 'allow_unsafe_links' => false];

    /**
     * HTML for a `.rich` block. Print it with {{ }}: an HtmlString is not escaped again. Null when nothing is left.
     */
    public static function toHtml(?string $text, int $topHeading = self::SECTION_TOP_HEADING): ?HtmlString
    {
        if (blank($text)) {
            return null;
        }

        $html = self::fitHeadings(self::removeImages(trim(Str::markdown($text, self::OPTIONS))), $topHeading);

        return trim(strip_tags($html)) === '' ? null : new HtmlString($html);
    }

    /**
     * Product images belong in the gallery; a Markdown image could also load from any external host.
     */
    private static function removeImages(string $html): string
    {
        return (string) preg_replace('/<img\b[^>]*>/i', '', $html);
    }

    /**
     * The highest heading lands on $topHeading whether the author started at `#` or `##`, so the page keeps one h1
     * and the text does not skip a level below the block it sits in.
     */
    private static function fitHeadings(string $html, int $topHeading): string
    {
        if (preg_match_all('/<h([1-6])\b/i', $html, $levels) === 0) {
            return $html;
        }

        $shift = $topHeading - min(array_map(intval(...), $levels[1]));

        return (string) preg_replace_callback(
            '/<(\/?)h([1-6])\b/i',
            fn (array $match): string => '<'.$match[1].'h'.min(6, (int) $match[2] + $shift),
            $html,
        );
    }

    /**
     * The same text without markup, on one line, for meta descriptions and clamped previews. Null when nothing is left.
     */
    public static function toText(?string $text): ?string
    {
        $html = self::toHtml($text)?->toHtml();

        if ($html === null) {
            return null;
        }

        $plain = Str::squish(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return $plain === '' ? null : $plain;
    }
}
