<?php

namespace Database\Factories;

use App\Models\Feature;
use App\Models\FeatureGroup;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Feature>
 */
class FeatureFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'feature_group_id' => FeatureGroup::factory(),
            'name' => [
                'uz' => $name.' (uz)',
                'ru' => $name.' (ru)',
                'en' => Str::ucfirst($name),
            ],
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 999999),
            'description' => null,
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }
}
