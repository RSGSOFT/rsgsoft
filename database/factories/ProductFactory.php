<?php

namespace Database\Factories;

use App\Enums\BusinessSize;
use App\Enums\Currency;
use App\Enums\Deployment;
use App\Enums\Platform;
use App\Enums\PricePeriod;
use App\Enums\ProductPriceDisplay;
use App\Enums\ProductStatus;
use App\Enums\SalesModel;
use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Default state: an active, published product with price on request, sold as licence resale.
 *
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(2, true));

        return [
            'vendor_id' => Vendor::factory(),
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 999999),
            'tagline' => [
                'uz' => fake()->sentence(6),
                'ru' => fake()->sentence(6),
                'en' => fake()->sentence(6),
            ],
            'description' => [
                'uz' => fake()->paragraph(),
                'ru' => fake()->paragraph(),
                'en' => fake()->paragraph(),
            ],
            'deployment' => fake()->randomElements(Deployment::cases(), fake()->numberBetween(1, 2)),
            'platforms' => fake()->randomElements(Platform::cases(), fake()->numberBetween(1, 3)),
            'business_sizes' => fake()->randomElements(BusinessSize::cases(), fake()->numberBetween(1, 3)),
            'ui_languages' => ['uz', 'ru'],
            'price_display' => ProductPriceDisplay::OnRequest,
            'price_from' => null,
            'currency' => Currency::Uzs,
            'price_period' => null,
            'status' => ProductStatus::Active,
            'is_featured' => false,
            'video_url' => null,
            'brochure' => null,
            'website_url' => null,
            'sales_model' => SalesModel::LicenseResale,
            'referral_url' => null,
            'revenue_share_percent' => null,
            'commercial_notes' => null,
            'meta_title' => null,
            'meta_description' => null,
            'sort_order' => fake()->numberBetween(0, 100),
            'published_at' => now()->subDay(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => ['status' => ProductStatus::Draft]);
    }

    public function comingSoon(): static
    {
        return $this->state(fn (array $attributes) => ['status' => ProductStatus::ComingSoon]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => ['status' => ProductStatus::Archived]);
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => ['is_featured' => true]);
    }

    /**
     * Active, but with a publish date in the future.
     */
    public function scheduled(): static
    {
        return $this->state(fn (array $attributes) => ['published_at' => now()->addWeek()]);
    }

    public function unscheduled(): static
    {
        return $this->state(fn (array $attributes) => ['published_at' => null]);
    }

    public function fromPrice(string $price = '1200000', Currency $currency = Currency::Uzs, ?PricePeriod $period = PricePeriod::Month): static
    {
        return $this->state(fn (array $attributes) => [
            'price_display' => ProductPriceDisplay::FromPrice,
            'price_from' => $price,
            'currency' => $currency,
            'price_period' => $period,
        ]);
    }

    public function priceHidden(): static
    {
        return $this->state(fn (array $attributes) => ['price_display' => ProductPriceDisplay::Hidden]);
    }

    /**
     * Sold through a referral link to the vendor (example.com is a reserved demo domain).
     */
    public function referral(string $url = 'https://example.com/ref/demo'): static
    {
        return $this->state(fn (array $attributes) => [
            'sales_model' => SalesModel::Referral,
            'referral_url' => $url,
            'revenue_share_percent' => null,
        ]);
    }

    /**
     * Demo share only; real percentages are entered by the owner in the admin panel.
     */
    public function revenueShare(?string $percent = '20.00'): static
    {
        return $this->state(fn (array $attributes) => [
            'sales_model' => SalesModel::RevenueShare,
            'referral_url' => null,
            'revenue_share_percent' => $percent,
        ]);
    }
}
