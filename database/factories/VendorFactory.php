<?php

namespace Database\Factories;

use App\Enums\Market;
use App\Enums\PartnerLevel;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Vendor>
 */
class VendorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 999999),
            'logo' => null,
            'country' => fake()->countryCode(),
            'market' => fake()->randomElement(Market::cases()),
            'partner_level' => fake()->randomElement(PartnerLevel::cases()),
            'website_url' => fake()->url(),
            'description' => [
                'uz' => fake()->sentence(),
                'ru' => fake()->sentence(),
                'en' => fake()->sentence(),
            ],
            'is_active' => true,
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }

    public function local(): static
    {
        return $this->state(fn (array $attributes) => ['market' => Market::Local, 'country' => 'UZ']);
    }

    public function global(): static
    {
        return $this->state(fn (array $attributes) => ['market' => Market::Global]);
    }

    public function ownProduct(): static
    {
        return $this->state(fn (array $attributes) => ['partner_level' => PartnerLevel::OwnProduct]);
    }
}
