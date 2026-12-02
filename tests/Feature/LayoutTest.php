<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, string> route name => path */
    private const PAGES = [
        'home' => '',
        'solutions.index' => '/solutions',
        'services' => '/services',
        'auto-id' => '/auto-id',
        'startup' => '/startup',
        'contact' => '/contact',
    ];

    public function test_every_stub_page_renders_with_nav_for_each_locale(): void
    {
        foreach (['uz', 'ru', 'en'] as $locale) {
            foreach (self::PAGES as $path) {
                $response = $this->get("/{$locale}{$path}");
                $response->assertOk();
                foreach (['solutions', 'services', 'auto-id', 'startup', 'contact'] as $destination) {
                    $response->assertSee('href="'.url("/{$locale}/{$destination}").'"', false);
                }
                $response->assertSee('data-menu-toggle', false);
            }
        }
    }

    public function test_brand_shows_rsg_once_as_the_logo_badge_followed_by_soft(): void
    {
        $this->assertFileExists(public_path('images/rsg-logo-wide.png'));

        $content = $this->get('/en/vendors')->assertOk()->getContent();
        $badge = preg_quote(asset('images/rsg-logo-wide.png'), '~');

        $this->assertSame(2, preg_match_all('~<img src="'.$badge.'"[^>]*alt="RSG"[^>]*>\s*<span class="text-red-text[^"]*">SOFT</span>~', $content));
        $this->assertDoesNotMatchRegularExpression('~<span>RSG\b~', $content);
    }

    public function test_header_and_sticky_cta_carry_source_param(): void
    {
        foreach (['uz', 'ru', 'en'] as $locale) {
            $content = $this->get("/{$locale}/vendors")->assertOk()->getContent();
            $cta = __('ui.cta.consultation', [], $locale);
            $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url("/{$locale}/contact"), '~').'\?source=header"[^>]*max-md:hidden[^>]*>'.preg_quote($cta, '~').'~', $content);
            $this->assertMatchesRegularExpression('~data-mobile-cta.*?\?source=sticky"[^>]*>'.preg_quote($cta, '~').'~s', $content);
        }
    }

    public function test_solutions_group_trigger_is_an_accessible_button(): void
    {
        $this->get('/en')
            ->assertSee('data-dropdown-toggle aria-expanded="false" aria-controls="nav-solutions-menu"', false)
            ->assertSee('id="nav-solutions-menu"', false)
            ->assertSee('data-accordion-toggle aria-expanded="false" aria-controls="mobile-solutions-menu"', false);
    }

    public function test_group_and_item_are_active_on_services_page(): void
    {
        $content = $this->get('/uz/services')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('~data-dropdown-toggle[^>]*class="[^"]* text-red-text"~s', $content);
        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url('/uz/services'), '~').'"\s+aria-current="page"~', $content);
        $this->assertMatchesRegularExpression('~data-dropdown-toggle[^>]*aria-current="true"~', $content);
        $this->assertMatchesRegularExpression('~data-accordion-toggle[^>]*aria-current="true"~', $content);
    }

    public function test_group_is_not_active_on_startup_page(): void
    {
        $content = $this->get('/uz/startup')->getContent();

        $this->assertDoesNotMatchRegularExpression('~data-dropdown-toggle[^>]*class="[^"]* text-red-text"~s', $content);
        $this->assertDoesNotMatchRegularExpression('~data-dropdown-toggle[^>]*aria-current~', $content);
    }

    public function test_html_lang_matches_locale(): void
    {
        foreach (['uz', 'ru', 'en'] as $locale) {
            $this->get("/{$locale}/services")->assertSee("<html lang=\"{$locale}\">", false);
        }
    }

    public function test_lang_switcher_links_to_same_page_in_other_locales(): void
    {
        $response = $this->get('/ru/auto-id');

        foreach (['uz', 'ru', 'en'] as $locale) {
            $this->assertMatchesRegularExpression('~<a href="'.preg_quote(url("/{$locale}/auto-id"), '~').'"\s+hreflang="'.$locale.'"~', $response->getContent());
        }
        $response->assertSee('aria-current="true"', false);
    }

    public function test_lang_switcher_keeps_the_active_language_in_the_middle(): void
    {
        $expected = [
            'uz' => ['en', 'uz', 'ru'],
            'ru' => ['uz', 'ru', 'en'],
            'en' => ['ru', 'en', 'uz'],
        ];

        foreach ($expected as $locale => $order) {
            $content = $this->get("/{$locale}/auto-id")->assertOk()->getContent();

            preg_match('~<nav aria-label="'.preg_quote(__('ui.a11y.language', [], $locale), '~').'".*?</nav>~s', $content, $switcher);
            $this->assertNotEmpty($switcher, $locale);

            preg_match_all('~hreflang="([a-z]{2})"~', $switcher[0], $codes);
            $this->assertSame($order, $codes[1], $locale);

            preg_match_all('~<a\b[^>]*>~s', $switcher[0], $links);
            $this->assertStringContainsString('aria-current="true"', $links[0][1], $locale);
        }
    }

    public function test_hreflang_alternates_are_present(): void
    {
        $response = $this->get('/en/startup');

        foreach (['uz', 'ru', 'en'] as $locale) {
            $response->assertSee('<link rel="alternate" hreflang="'.$locale.'" href="'.url("/{$locale}/startup").'">', false);
        }
    }

    public function test_locale_links_do_not_carry_query_strings(): void
    {
        $response = $this->get('/en/services?utm_source=ads&q=foo');

        foreach (['uz', 'ru', 'en'] as $locale) {
            $response->assertSee('hreflang="'.$locale.'" href="'.url("/{$locale}/services").'"', false);
        }
        $response->assertDontSee('utm_source', false);
    }

    public function test_ui_preview_is_not_available_outside_local(): void
    {
        $this->assertFalse(app()->environment('local'));
        $this->get('/en/ui')->assertNotFound();
    }

    public function test_footer_hides_contacts_until_they_are_filled_in(): void
    {
        $this->get('/en')
            ->assertDontSee('[PLACEHOLDER: phone]', false)
            ->assertDontSee('[PLACEHOLDER: email]', false)
            ->assertDontSee(__('ui.footer.contacts', [], 'en'));
    }

    public function test_footer_links_only_to_existing_pages_in_the_current_locale(): void
    {
        foreach (['uz', 'ru', 'en'] as $locale) {
            $content = $this->get("/{$locale}/vendors")->assertOk()->getContent();
            $footer = substr($content, (int) strpos($content, '<footer'));

            foreach (['solutions', 'services', 'auto-id', 'startup', 'vendors', 'contact'] as $destination) {
                $this->assertStringContainsString('href="'.url("/{$locale}/{$destination}").'"', $footer);
            }
            $this->assertStringContainsString(__('ui.nav.partners', [], $locale), $footer);
            $this->assertStringContainsString(__('ui.footer.tagline', [], $locale), $footer);
            $this->assertStringNotContainsString('privacy', strtolower($footer));
            $this->assertStringNotContainsString('STIR', $footer);
            $this->assertSame(1, substr_count($footer, 'hreflang="uz"'));
        }
    }

    public function test_header_wordmark_does_not_wrap(): void
    {
        $this->get('/en')->assertSee('whitespace-nowrap', false)->assertSee('max-[399px]:hidden', false);
    }

    private function layout(string $attributes = '', string $slots = ''): string
    {
        app()->setLocale('en');
        URL::defaults(['locale' => 'en']);

        return (string) $this->blade("<x-layouts.app title=\"T\" {$attributes}>body{$slots}</x-layouts.app>");
    }

    public function test_robots_and_canonical_are_output_only_when_given(): void
    {
        $plain = $this->layout();
        $this->assertStringNotContainsString('name="robots"', $plain);
        $this->assertStringNotContainsString('rel="canonical"', $plain);

        $set = $this->layout('robots="noindex,follow" canonical="https://soft.rsg.uz/en/solutions"');
        $this->assertStringContainsString('<meta name="robots" content="noindex,follow">', $set);
        $this->assertStringContainsString('<link rel="canonical" href="https://soft.rsg.uz/en/solutions">', $set);
    }

    public function test_default_header_and_sticky_cta_are_unchanged(): void
    {
        $html = $this->layout();

        $this->assertMatchesRegularExpression('~<a href="[^"]*/en/contact\?source=header"[^>]*bg-red-fill[^>]*max-md:hidden~', $html);
        $this->assertMatchesRegularExpression('~data-mobile-cta.*?\?source=sticky"~s', $html);
    }

    public function test_header_cta_prop_replaces_the_label_link_and_variant(): void
    {
        $html = $this->layout(':header-cta="[\'label\' => \'Ask about X\', \'href\' => \'/en/contact?source=product_header\', \'variant\' => \'ghost\']"');

        $this->assertMatchesRegularExpression('~<a href="/en/contact\?source=product_header"[^>]*border-line[^>]*max-md:hidden[^>]*>Ask about X</a>~', $html);
        $this->assertStringNotContainsString('source=header', $html);
    }

    public function test_mobile_cta_slot_replaces_the_sticky_bar_content_and_keeps_the_marker(): void
    {
        $html = $this->layout('', '<x-slot:mobile-cta><a href="/custom-sticky">Custom bar</a></x-slot:mobile-cta>');

        $this->assertMatchesRegularExpression('~<div data-mobile-cta[^>]*>\s*<a href="/custom-sticky">Custom bar</a>~', $html);
        $this->assertStringNotContainsString('source=sticky', $html);
    }
}
