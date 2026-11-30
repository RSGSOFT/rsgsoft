<?php

namespace App\Services;

use App\Enums\Locale;
use App\Models\SiteSetting;
use Carbon\CarbonInterface;

/**
 * The privacy policy page. The text is plain text from the admin: paragraphs are split by blank lines and the view
 * prints them escaped. Footer and lead form links use SiteContacts::hasPrivacyPolicy(), which is cached.
 */
class PrivacyPolicy
{
    /**
     * Text in the current language, then the site default, then the first language that has any, or null when none has.
     *
     * @return array{paragraphs: list<string>, updated_at: ?CarbonInterface}|null
     */
    public function forCurrentLocale(): ?array
    {
        $settings = SiteSetting::current();
        $translations = self::filledTranslations($settings);

        if ($translations === []) {
            return null;
        }

        $text = $translations[app()->getLocale()]
            ?? $translations[Locale::default()->value]
            ?? reset($translations);

        return [
            'paragraphs' => self::paragraphs($text),
            'updated_at' => $settings->privacy_updated_at,
        ];
    }

    public static function hasText(SiteSetting $settings): bool
    {
        return self::filledTranslations($settings) !== [];
    }

    /**
     * Paragraphs separated by one or more blank lines; single line breaks stay inside a paragraph.
     *
     * @return list<string>
     */
    public static function paragraphs(string $text): array
    {
        $parts = preg_split('/\R[ \t]*\R\s*/u', trim($text)) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn (string $part): bool => $part !== ''));
    }

    /**
     * @return array<string, string> locale => text, supported locales only, in tab order
     */
    private static function filledTranslations(SiteSetting $settings): array
    {
        $translations = $settings->getTranslations('privacy_policy');
        $filled = [];

        foreach (Locale::values() as $locale) {
            $value = $translations[$locale] ?? null;

            if (is_string($value) && trim($value) !== '') {
                $filled[$locale] = $value;
            }
        }

        return $filled;
    }
}
