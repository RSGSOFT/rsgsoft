<?php

namespace Database\Factories;

use App\Enums\IntegrationType;
use App\Models\Integration;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Integration>
 */
class IntegrationFactory extends Factory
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
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 999999),
            'type' => fake()->randomElement(IntegrationType::cases()),
            'logo' => null,
        ];
    }

    public function ofType(IntegrationType $type): static
    {
        return $this->state(fn (array $attributes) => ['type' => $type]);
    }
}
