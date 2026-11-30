<?php

namespace App\Enums;

enum Locale: string
{
    case Uz = 'uz';
    case Ru = 'ru';
    case En = 'en';

    public function label(): string
    {
        return __('locales.'.$this->value);
    }

    /**
     * The language_TERRITORY form Open Graph expects.
     */
    public function ogLocale(): string
    {
        return match ($this) {
            self::Uz => 'uz_UZ',
            self::Ru => 'ru_RU',
            self::En => 'en_US',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * The site default. Not config('app.locale'): App::setLocale() overwrites that with the locale of the request.
     */
    public static function default(): self
    {
        return self::tryFrom(config('app.fallback_locale')) ?? self::Uz;
    }

    /**
     * Regex for the {locale} route parameter.
     */
    public static function routePattern(): string
    {
        return implode('|', self::values());
    }
}
