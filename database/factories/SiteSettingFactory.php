<?php

namespace Database\Factories;

use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteSetting>
 */
class SiteSettingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'phone' => '+998 71 200 00 00',
            'email' => 'info@example.test',
            'telegram' => 'example_support',
            'address' => ['uz' => 'Toshkent, Sinov 1', 'ru' => 'Ташкент, Тестовая 1', 'en' => 'Tashkent, Test 1'],
            'working_hours' => ['uz' => 'Du–Ju 9:00–18:00', 'ru' => 'Пн–Пт 9:00–18:00', 'en' => 'Mon–Fri 9:00–18:00'],
            'response_time' => ['uz' => '15 daqiqa', 'ru' => '15 минут', 'en' => '15 minutes'],
            'requisites' => ['uz' => 'Sinov MChJ', 'ru' => 'ООО Тест', 'en' => 'Test LLC'],
            'privacy_policy' => null,
            'privacy_updated_at' => null,
        ];
    }

    /**
     * Test text only: the real policy comes from the owner.
     */
    public function withPrivacyPolicy(): static
    {
        return $this->state(fn (): array => [
            'privacy_policy' => [
                'uz' => "Sinov siyosati, birinchi xatboshi.\n\nSinov siyosati, ikkinchi xatboshi.",
                'ru' => "Тестовая политика, первый абзац.\n\nТестовая политика, второй абзац.",
                'en' => "Test policy, first paragraph.\n\nTest policy, second paragraph.",
            ],
            'privacy_updated_at' => '2026-11-01',
        ]);
    }
}
