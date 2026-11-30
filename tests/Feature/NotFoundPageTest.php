<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotFoundPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_url_in_each_locale_shows_the_site_page_in_that_language(): void
    {
        foreach (['uz', 'ru', 'en'] as $locale) {
            $this->get("/{$locale}/no-such-page")->assertNotFound()
                ->assertSee('<html lang="'.$locale.'">', false)
                ->assertSee(__('ui.not_found.title', [], $locale))
                ->assertSee('<meta name="robots" content="noindex">', false)
                ->assertSee('action="'.url("/{$locale}/search").'"', false)
                ->assertSee('href="'.url("/{$locale}/solutions").'"', false)
                ->assertSee('href="'.url("/{$locale}/contact").'"', false);
        }
    }

    public function test_url_without_a_locale_uses_the_default_language(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('<html lang="uz">', false);
    }

    public function test_missing_product_shows_the_same_page(): void
    {
        $this->get('/ru/products/missing')->assertNotFound()->assertSee(__('ui.not_found.title', [], 'ru'));
    }
}
