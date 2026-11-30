<?php

namespace App\Support;

use App\Enums\Locale;
use Illuminate\Database\Eloquent\Model;

/**
 * Helpers for spatie/laravel-translatable JSON fields edited in the admin panel.
 */
class Translations
{
    /**
     * One empty string per supported locale, in tab order.
     *
     * @return array<string, string>
     */
    public static function empty(): array
    {
        return array_fill_keys(Locale::values(), '');
    }

    /**
     * Current translations of a field for the form inputs (missing locales as '').
     *
     * @return array<string, string>
     */
    public static function forForm(Model $model, string $key): array
    {
        $values = self::empty();

        foreach (Locale::values() as $locale) {
            $value = $model->getTranslation($key, $locale, false);
            $values[$locale] = is_string($value) ? $value : '';
        }

        return $values;
    }

    /**
     * Replace all translations of a field: blank locales are removed, an all-blank field becomes null.
     *
     * @param  array<string, mixed>  $values
     */
    public static function apply(Model $model, string $key, array $values): void
    {
        $clean = self::clean($values);

        if ($clean === []) {
            $model->forgetTranslations($key, asNull: true);

            return;
        }

        $model->replaceTranslations($key, $clean);
    }

    /**
     * Trimmed, non-blank values of the supported locales, in tab order.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, string>
     */
    public static function clean(array $values): array
    {
        $clean = [];

        foreach (Locale::values() as $locale) {
            $value = $values[$locale] ?? null;

            if (is_string($value) && trim($value) !== '') {
                $clean[$locale] = trim($value);
            }
        }

        return $clean;
    }

    /**
     * JSON for a translatable column written without a model (pivot rows): null when every locale is blank.
     *
     * @param  array<string, mixed>  $values
     */
    public static function toJson(array $values): ?string
    {
        $clean = self::clean($values);

        return $clean === [] ? null : json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * Locales with no text for the field.
     *
     * @return list<string>
     */
    public static function missingLocales(Model $model, string $key): array
    {
        return array_values(array_filter(
            Locale::values(),
            function (string $locale) use ($model, $key): bool {
                $value = $model->getTranslation($key, $locale, false);

                return ! is_string($value) || trim($value) === '';
            },
        ));
    }
}
