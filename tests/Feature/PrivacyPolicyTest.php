<?php

namespace Tests\Feature;

use App\Livewire\Admin\Forms\PrivacyPolicyForm;
use App\Livewire\Admin\Settings\PrivacyPolicyEdit;
use App\Livewire\Admin\Settings\SettingsEdit;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\CatalogCache;
use App\Services\PrivacyPolicy;
use App\Services\SiteContacts;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PrivacyPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML($html);

        return new DOMXPath($document);
    }

    public function test_only_admins_open_the_screen(): void
    {
        $this->get(route('admin.privacy.index'))->assertRedirect();

        $this->actingAs(User::factory()->create())->get(route('admin.privacy.index'))->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.privacy.index'))->assertOk()
            ->assertSee('data-admin-nav="privacy"', false)
            ->assertSee(__('admin.privacy.title', [], 'en'));
    }

    public function test_a_non_admin_cannot_save_through_the_component(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(PrivacyPolicyEdit::class)->assertForbidden();

        $this->assertSame(0, SiteSetting::count());
    }

    public function test_admin_saves_the_policy_and_the_site_shows_it_at_once(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/en/privacy')->assertNotFound();

        Livewire::test(PrivacyPolicyEdit::class)
            ->set('form.privacy_policy.en', "First paragraph.\n\nSecond paragraph,\nsame paragraph.")
            ->set('form.privacy_policy.ru', 'Первый абзац.')
            ->set('form.privacy_updated_at', '2026-11-01')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('saved', true);

        $this->assertSame(1, SiteSetting::count());
        $this->assertSame('2026-11-01', SiteSetting::first()->privacy_updated_at->toDateString());

        $response = $this->get('/en/privacy')->assertOk();
        $content = $response->getContent();
        $xpath = $this->xpath($content);

        $this->assertSame(1, substr_count($content, '<h1'));
        $this->assertSame(['First paragraph.', "Second paragraph,\nsame paragraph."], array_map(
            fn ($node): string => $node->textContent,
            iterator_to_array($xpath->query('//*[@data-privacy-text]/p')),
        ));
        $this->assertSame(1, $xpath->query('//time[@datetime="2026-11-01"]')->length);
        $this->assertSame(1, $xpath->query('//nav[@aria-label="'.__('catalog.breadcrumbs.label', [], 'en').'"]//a[@href="'.url('/en').'"]')->length);
        $response->assertSee('<meta name="description" content="'.e(__('ui.privacy.description', [], 'en')).'">', false)
            ->assertSee('<link rel="alternate" hreflang="uz" href="'.url('/uz/privacy').'">', false)
            ->assertSee('<link rel="alternate" hreflang="x-default" href="'.url('/uz/privacy').'">', false)
            ->assertSee('<link rel="canonical" href="'.url('/en/privacy').'">', false)
            ->assertDontSee('name="robots"', false);

        $this->get('/ru/privacy')->assertOk()->assertSee('Первый абзац.');
    }

    public function test_the_screen_loads_the_saved_values_and_a_save_keeps_the_contacts(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        SiteSetting::factory()->withPrivacyPolicy()->create();

        Livewire::test(PrivacyPolicyEdit::class)
            ->assertSet('form.privacy_policy.en', "Test policy, first paragraph.\n\nTest policy, second paragraph.")
            ->assertSet('form.privacy_updated_at', '2026-11-01')
            ->set('form.privacy_policy', ['uz' => '', 'ru' => '', 'en' => ''])
            ->set('form.privacy_updated_at', '')
            ->call('save')
            ->assertHasNoErrors();

        $settings = SiteSetting::first();
        $this->assertNull($settings->privacy_updated_at);
        $this->assertFalse(PrivacyPolicy::hasText($settings));
        $this->assertSame('+998 71 200 00 00', $settings->phone);
        $this->assertSame('Tashkent, Test 1', $settings->getTranslation('address', 'en'));
        $this->get('/en/privacy')->assertNotFound();
    }

    public function test_saving_contacts_keeps_the_policy(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        SiteSetting::factory()->withPrivacyPolicy()->create();

        Livewire::test(SettingsEdit::class)
            ->set('form.phone', '+998 71 300 00 00')
            ->call('save')
            ->assertHasNoErrors();

        $settings = SiteSetting::first();
        $this->assertSame('+998 71 300 00 00', $settings->phone);
        $this->assertTrue(PrivacyPolicy::hasText($settings));
        $this->assertSame('2026-11-01', $settings->privacy_updated_at->toDateString());
    }

    public function test_invalid_values_are_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(PrivacyPolicyEdit::class)
            ->set('form.privacy_policy.en', str_repeat('a', PrivacyPolicyForm::TEXT_MAX + 1))
            ->set('form.privacy_updated_at', 'yesterday-ish')
            ->call('save')
            ->assertHasErrors(['form.privacy_policy.en', 'form.privacy_updated_at'])
            ->assertSet('saved', false);

        $this->assertSame(0, SiteSetting::count());
    }

    public function test_a_long_text_within_the_limit_is_accepted(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(PrivacyPolicyEdit::class)
            ->set('form.privacy_policy.uz', str_repeat('a', PrivacyPolicyForm::TEXT_MAX))
            ->call('save')
            ->assertHasNoErrors();
    }

    public function test_html_in_the_text_is_escaped(): void
    {
        SiteSetting::factory()->create(['privacy_policy' => ['en' => "<script>alert(1)</script>\n\n<b>bold</b>"]]);

        $this->get('/en/privacy')->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<b>bold</b>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_an_empty_language_falls_back_to_the_default_one(): void
    {
        SiteSetting::factory()->create(['privacy_policy' => ['uz' => 'Faqat oʻzbekcha matn.', 'ru' => 'Только русский текст.']]);

        $this->get('/en/privacy')->assertOk()->assertSee('Faqat oʻzbekcha matn.')->assertDontSee('Только русский текст.');
        $this->get('/ru/privacy')->assertOk()->assertSee('Только русский текст.');
    }

    public function test_text_in_a_non_default_language_only_still_shows_everywhere(): void
    {
        SiteSetting::factory()->create(['privacy_policy' => ['ru' => 'Только русский текст.']]);

        $this->get('/uz/privacy')->assertOk()->assertSee('Только русский текст.');
        $this->get('/en/privacy')->assertOk()->assertSee('Только русский текст.');
    }

    public function test_the_page_is_not_found_without_text(): void
    {
        $this->get('/en/privacy')->assertNotFound();

        SiteSetting::factory()->create(['privacy_policy' => ['uz' => '   ', 'en' => ''], 'privacy_updated_at' => '2026-11-01']);
        SiteContacts::forget();

        foreach (['uz', 'ru', 'en'] as $locale) {
            $this->get("/{$locale}/privacy")->assertNotFound();
        }
    }

    public function test_the_date_line_is_hidden_when_no_date_is_set(): void
    {
        SiteSetting::factory()->withPrivacyPolicy()->create(['privacy_updated_at' => null]);

        $this->get('/en/privacy')->assertOk()->assertDontSee('data-privacy-updated', false);
    }

    public function test_the_sitemap_lists_the_page_only_when_text_exists(): void
    {
        app(CatalogCache::class)->invalidate();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/privacy');

        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(PrivacyPolicyEdit::class)
            ->set('form.privacy_policy.uz', 'Matn.')
            ->set('form.privacy_updated_at', '2026-11-01')
            ->call('save')
            ->assertHasNoErrors();

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        foreach (['uz', 'ru', 'en'] as $locale) {
            $this->assertStringContainsString('<loc>'.url("/{$locale}/privacy").'</loc>', $xml);
        }
        $this->assertStringContainsString('<lastmod>2026-11-01</lastmod>', $xml);
    }

    public function test_the_lead_form_links_to_the_policy_only_when_it_exists(): void
    {
        foreach (['uz', 'ru', 'en'] as $locale) {
            $label = $this->xpath($this->get("/{$locale}/contact")->assertOk()->getContent())->query('//label[@for="lead-consent"]')->item(0);
            $this->assertStringNotContainsString('PLACEHOLDER', $label->textContent);
            $this->assertSame(0, $label->getElementsByTagName('a')->length);
        }

        SiteSetting::factory()->withPrivacyPolicy()->create();

        foreach (['uz', 'ru', 'en'] as $locale) {
            $label = $this->xpath($this->get("/{$locale}/contact")->assertOk()->getContent())->query('//label[@for="lead-consent"]')->item(0);
            $link = $label->getElementsByTagName('a')->item(0);
            $this->assertNotNull($link);
            $this->assertSame(url("/{$locale}/privacy"), $link->getAttribute('href'));
            $this->assertSame('_blank', $link->getAttribute('target'));
            $this->assertStringContainsString('noopener', $link->getAttribute('rel'));
            $this->assertStringContainsString(__('lead_form.consent.privacy_link', [], $locale), $link->textContent);
        }
    }

    public function test_the_footer_links_to_the_policy_only_when_it_exists(): void
    {
        $footer = fn (): string => strstr($this->get('/en/services')->assertOk()->getContent(), '<footer');

        $this->assertStringNotContainsString('href="'.url('/en/privacy').'"', $footer());

        SiteSetting::factory()->withPrivacyPolicy()->create();

        $this->assertStringContainsString('href="'.url('/en/privacy').'"', $footer());
        $this->assertStringContainsString(__('ui.footer.privacy', [], 'en'), $footer());
    }

    public function test_the_link_check_adds_no_query_once_contacts_are_cached(): void
    {
        SiteSetting::factory()->withPrivacyPolicy()->create();
        app(SiteContacts::class)->phone();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/en/services')->assertOk()->assertSee('href="'.url('/en/privacy').'"', false);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame([], array_filter($queries, fn (array $query): bool => str_contains($query['query'], 'site_settings')));
    }
}
