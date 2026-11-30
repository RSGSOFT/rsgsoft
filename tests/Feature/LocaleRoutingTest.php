<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_default_locale_without_accept_language(): void
    {
        $this->get('/', ['Accept-Language' => ''])->assertRedirect('/uz');
    }

    public function test_root_redirects_to_preferred_supported_language(): void
    {
        $this->get('/', ['Accept-Language' => 'ru-RU,ru;q=0.9,en;q=0.8'])
            ->assertRedirect('/ru');
    }

    public function test_root_falls_back_to_default_for_unsupported_language(): void
    {
        $this->get('/', ['Accept-Language' => 'de-DE,de;q=0.9'])
            ->assertRedirect('/uz');
    }

    public function test_each_supported_locale_home_responds_and_sets_app_locale(): void
    {
        foreach (['uz', 'ru', 'en'] as $locale) {
            $this->get("/{$locale}")->assertOk();
            $this->assertSame($locale, app()->getLocale());
            $this->assertStringEndsWith("/{$locale}", route('home'));
        }
    }

    public function test_unsupported_locale_prefix_returns_404(): void
    {
        $this->get('/de')->assertNotFound();
    }
}
