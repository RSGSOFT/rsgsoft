<?php

namespace Database\Factories;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Enums\Locale;
use App\Enums\StoresCount;
use App\Models\Edition;
use App\Models\Lead;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => LeadType::Consultation,
            'product_id' => null,
            'edition_id' => null,
            'vendor_id' => null,
            'name' => fake()->name(),
            'phone' => '998'.fake()->numerify('#########'),
            'company' => fake()->optional()->company(),
            'email' => fake()->optional()->safeEmail(),
            'stores_count' => fake()->optional()->randomElement(StoresCount::cases()),
            'message' => fake()->optional()->sentence(),
            'locale' => fake()->randomElement(Locale::cases()),
            'source_url' => fake()->url(),
            'utm' => null,
            'ip_hash' => hash('sha256', fake()->ipv4()),
            'status' => LeadStatus::New,
            'manager_note' => null,
            'telegram_sent_at' => null,
        ];
    }

    /**
     * A demo or price request tied to a product (and its vendor).
     */
    public function forProduct(?Product $product = null, LeadType $type = LeadType::Demo): static
    {
        return $this->state(function (array $attributes) use ($product, $type) {
            $product ??= Product::factory()->create();

            return [
                'type' => $type,
                'product_id' => $product->getKey(),
                'vendor_id' => $product->vendor_id,
            ];
        });
    }

    public function forEdition(Edition $edition): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => LeadType::Price,
            'product_id' => $edition->product_id,
            'edition_id' => $edition->getKey(),
            'vendor_id' => $edition->product->vendor_id,
        ]);
    }

    public function withStatus(LeadStatus $status): static
    {
        return $this->state(fn (array $attributes) => ['status' => $status]);
    }

    public function sentToTelegram(): static
    {
        return $this->state(fn (array $attributes) => ['telegram_sent_at' => now()]);
    }

    public function withUtm(): static
    {
        return $this->state(fn (array $attributes) => [
            'utm' => ['utm_source' => 'google', 'utm_medium' => 'cpc', 'utm_campaign' => 'test'],
        ]);
    }
}
