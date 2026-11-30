<?php

namespace Database\Factories;

use App\Models\FeatureGroup;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FeatureGroup>
 */
class FeatureGroupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => [
                'uz' => $name.' (uz)',
                'ru' => $name.' (ru)',
                'en' => Str::title($name),
            ],
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }
}
