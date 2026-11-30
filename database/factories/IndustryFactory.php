<?php

namespace Database\Factories;

use App\Models\Industry;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Industry>
 */
class IndustryFactory extends Factory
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
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 999999),
            'icon' => null,
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }
}
