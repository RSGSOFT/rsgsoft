<?php

namespace App\Services;

use App\Enums\Locale;
use App\Models\SiteSetting;
use App\Support\PhoneNumber;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\Cache;

/**
 * Company contacts for public pages, cached as plain values because the footer reads them on every page.
 * An empty value means "don't show this line": pages must not print a placeholder or a dead link.
 */
#[Scoped]
class SiteContacts
{
    private const CACHE_KEY = 'site_contacts';

    private const CACHE_TTL = 3600;

    /**
     * @var array<string, mixed>|null
     */
    private ?array $values = null;

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
        app()->forgetInstance(self::class);
    }

    /**
     * Contact lines in display order; only the filled ones.
     *
     * @return list<array{key: string, value: string, href: ?string}>
     */
    public function items(): array
    {
        $items = [
            ['key' => 'phone', 'value' => $this->phone(), 'href' => $this->phoneHref()],
            ['key' => 'email', 'value' => $this->email(), 'href' => $this->email() ? 'mailto:'.$this->email() : null],
            ['key' => 'telegram', 'value' => $this->telegramLabel(), 'href' => $this->telegramHref()],
            ['key' => 'address', 'value' => $this->address(), 'href' => null],
        ];

        return array_values(array_filter($items, fn (array $item): bool => filled($item['value'])));
    }

    public function phone(): ?string
    {
        return $this->value('phone');
    }

    public function phoneHref(): ?string
    {
        return $this->phone() ? 'tel:'.PhoneNumber::normalize($this->phone()) : null;
    }

    public function email(): ?string
    {
        return $this->value('email');
    }

    public function telegramLabel(): ?string
    {
        return $this->value('telegram') ? '@'.$this->value('telegram') : null;
    }

    public function telegramHref(): ?string
    {
        return $this->value('telegram') ? 'https://t.me/'.$this->value('telegram') : null;
    }

    public function address(): ?string
    {
        return $this->translated('address');
    }

    public function workingHours(): ?string
    {
        return $this->translated('working_hours');
    }

    public function responseTime(): ?string
    {
        return $this->translated('response_time');
    }

    public function requisites(): ?string
    {
        return $this->translated('requisites');
    }

    /**
     * True when the privacy policy has text in at least one language: the footer and the lead form link to it then.
     */
    public function hasPrivacyPolicy(): bool
    {
        return (bool) ($this->values()['has_privacy_policy'] ?? false);
    }

    /**
     * "Last updated" date of the privacy policy as Y-m-d, for the sitemap.
     */
    public function privacyUpdatedAt(): ?string
    {
        return $this->value('privacy_updated_at');
    }

    private function value(string $key): ?string
    {
        $value = $this->values()[$key] ?? null;

        return filled($value) ? $value : null;
    }

    /**
     * The current language, then the site default, so a line filled in one language still shows.
     */
    private function translated(string $key): ?string
    {
        $translations = $this->values()[$key] ?? [];

        return $translations[app()->getLocale()] ?? $translations[Locale::default()->value] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    private function values(): array
    {
        return $this->values ??= Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function (): array {
            $settings = SiteSetting::current();

            return [
                'phone' => $settings->phone,
                'email' => $settings->email,
                'telegram' => $settings->telegram,
                ...collect(SiteSetting::CONTACT_TRANSLATABLE)
                    ->mapWithKeys(fn (string $key): array => [$key => array_filter($settings->getTranslations($key), 'filled')])
                    ->all(),
                // Only whether the policy exists: the text itself is long and only the privacy page needs it.
                'has_privacy_policy' => PrivacyPolicy::hasText($settings),
                'privacy_updated_at' => $settings->privacy_updated_at?->toDateString(),
            ];
        });
    }
}
