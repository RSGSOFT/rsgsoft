<?php

namespace App\Services;

use App\Enums\Currency;
use App\Enums\PricePeriod;
use App\Enums\PriceTagType;

/**
 * The price to show for a product or an edition. Build it with
 * App\Services\PriceFormatter; render it with text().
 */
final readonly class PriceTag
{
    public function __construct(
        public PriceTagType $type,
        public ?string $amount = null,
        public ?Currency $currency = null,
        public ?PricePeriod $period = null,
    ) {}

    public static function onRequest(): self
    {
        return new self(PriceTagType::OnRequest);
    }

    public static function hidden(): self
    {
        return new self(PriceTagType::Hidden);
    }

    public static function free(): self
    {
        return new self(PriceTagType::Free);
    }

    public function isFree(): bool
    {
        return $this->type === PriceTagType::Free;
    }

    public function isHidden(): bool
    {
        return $this->type === PriceTagType::Hidden;
    }

    public function isOnRequest(): bool
    {
        return $this->type === PriceTagType::OnRequest;
    }

    public function hasAmount(): bool
    {
        return $this->amount !== null && $this->currency !== null;
    }

    /**
     * Amount with currency, e.g. "1 200 000 so'm" or "$1,200". Null when there is no amount.
     * UZS groups are joined with U+00A0, so a number never breaks across lines.
     */
    public function formattedAmount(?string $locale = null): ?string
    {
        if (! $this->hasAmount()) {
            return null;
        }

        $number = match ($this->currency) {
            Currency::Uzs => number_format((float) $this->amount, 0, '.', "\u{00A0}"),
            Currency::Usd => number_format(
                (float) $this->amount,
                fmod((float) $this->amount, 1.0) === 0.0 ? 0 : 2,
                '.',
                ',',
            ),
        };

        return __('price.amount.'.$this->currency->value, ['amount' => $number], $locale);
    }

    /**
     * Text to show, or null when the price is hidden.
     */
    public function text(?string $locale = null): ?string
    {
        if ($this->type === PriceTagType::Hidden) {
            return null;
        }

        if ($this->type === PriceTagType::Free) {
            return __('price.free', [], $locale);
        }

        if ($this->type === PriceTagType::OnRequest || ! $this->hasAmount()) {
            return __('price.on_request', [], $locale);
        }

        $key = $this->type === PriceTagType::From ? 'price.from' : 'price.exact';
        $replace = ['price' => $this->formattedAmount($locale)];

        if ($this->period !== null) {
            $key .= '_with_period';
            $replace['period'] = __('price.period.'.$this->period->value, [], $locale);
        }

        return __($key, $replace, $locale);
    }
}
