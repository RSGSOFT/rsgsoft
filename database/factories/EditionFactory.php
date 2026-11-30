<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Enums\EditionPriceDisplay;
use App\Enums\LicenseType;
use App\Enums\PricePeriod;
use App\Models\Edition;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Default state: a subscription plan with price on request.
 *
 * @extends Factory<Edition>
 */
class EditionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->word());

        return [
            'product_id' => Product::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 999999),
            'description' => [
                'uz' => fake()->sentence(),
                'ru' => fake()->sentence(),
                'en' => fake()->sentence(),
            ],
            'includes' => [
                'uz' => [fake()->sentence(3), fake()->sentence(3)],
                'ru' => [fake()->sentence(3), fake()->sentence(3)],
                'en' => [fake()->sentence(3), fake()->sentence(3)],
            ],
            'license_type' => LicenseType::Subscription,
            'price_display' => EditionPriceDisplay::OnRequest,
            'price' => null,
            'currency' => Currency::Uzs,
            'price_period' => null,
            'limits' => ['users' => 5, 'stores' => 1, 'terminals' => null],
            'is_recommended' => false,
            'sort_order' => fake()->numberBetween(0, 10),
        ];
    }

    public function fromPrice(string $price = '500000', Currency $currency = Currency::Uzs, ?PricePeriod $period = PricePeriod::Month): static
    {
        return $this->state(fn (array $attributes) => [
            'price_display' => EditionPriceDisplay::FromPrice,
            'price' => $price,
            'currency' => $currency,
            'price_period' => $period,
        ]);
    }

    public function exact(string $price = '500000', Currency $currency = Currency::Uzs, ?PricePeriod $period = PricePeriod::Month): static
    {
        return $this->state(fn (array $attributes) => [
            'price_display' => EditionPriceDisplay::Exact,
            'price' => $price,
            'currency' => $currency,
            'price_period' => $period,
        ]);
    }

    public function recommended(): static
    {
        return $this->state(fn (array $attributes) => ['is_recommended' => true]);
    }

    public function perpetual(): static
    {
        return $this->state(fn (array $attributes) => ['license_type' => LicenseType::Perpetual]);
    }
}
