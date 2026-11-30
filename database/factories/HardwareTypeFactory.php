<?php

namespace Database\Factories;

use App\Models\HardwareType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<HardwareType>
 */
class HardwareTypeFactory extends Factory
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
        ];
    }
}
