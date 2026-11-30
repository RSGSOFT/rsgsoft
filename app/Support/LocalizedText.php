<?php

namespace App\Support;

use App\Enums\Locale;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads a translatable field for a public page: the current locale, else the first locale that has text.
 */
class LocalizedText
{
    /**
     * The text, and the other locale it came from (for a lang attribute). The second value is null
     * when the text is in the current locale.
     *
     * @return array{0: ?string, 1: ?string}
     */
    public static function first(Model $model, string $field): array
    {
        $current = app()->getLocale();

        foreach ([$current, ...Locale::values()] as $locale) {
            $text = $model->getTranslation($field, $locale, false);

            if (is_string($text) && trim($text) !== '') {
                return [$text, $locale === $current ? null : $locale];
            }
        }

        return [null, null];
    }

    public static function text(Model $model, string $field): ?string
    {
        return self::first($model, $field)[0];
    }

    /**
     * A translatable list of lines: the current locale, else the first locale that has lines.
     *
     * @return list<string>
     */
    public static function lines(Model $model, string $field): array
    {
        foreach ([app()->getLocale(), ...Locale::values()] as $locale) {
            $lines = $model->getTranslation($field, $locale, false);

            $lines = is_array($lines)
                ? array_values(array_filter($lines, fn (mixed $line): bool => is_string($line) && trim($line) !== ''))
                : [];

            if ($lines !== []) {
                return $lines;
            }
        }

        return [];
    }
}
