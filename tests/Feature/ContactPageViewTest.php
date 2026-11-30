<?php

namespace Tests\Feature;

use App\Models\Edition;
use App\Models\Product;
use App\Models\Vendor;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * The markup of the contact page and lead form (home.md §4.12). Controller, validation and storage are pinned in the backend tests.
 */
class ContactPageViewTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALES = ['uz', 'ru', 'en'];

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8">'.$html);
        libxml_clear_errors();

        return new DOMXPath($document);
    }

    /**
     * Posts the form from the contact page and returns the page the visitor lands on. Goes through the real
     * endpoint because the session is JSON-serialized, so an error bag can't be seeded with withSession().
     *
     * @param  array<string, mixed>  $data
     */
    private function submit(array $data): TestResponse
    {
        return $this->from('/en/contact')->followingRedirects()->post('/en/leads', ['type' => 'contact', ...$data]);
    }

    public function test_page_renders_with_one_h1_form_and_labels_on_every_input(): void
    {
        foreach (self::LOCALES as $locale) {
            $response = $this->get("/{$locale}/contact")->assertOk();
            $html = $response->getContent();
            $this->assertSame(1, substr_count($html, '<h1'));
            $response->assertSee('id="lead-form"', false)
                ->assertSee('data-hide-mobile-cta', false)
                ->assertSee('action="'.route('leads.store', ['locale' => $locale]).'"', false)
                ->assertSee(__('lead_form.heading.contact', [], $locale))
                ->assertSee(__('lead_form.consent.label', [], $locale));

            $xpath = $this->xpath($html);
            $controls = $xpath->query('//form[@data-lead-form]//*[(self::input and not(@type="hidden") and not(@name="website")) or self::select or self::textarea]');
            $this->assertGreaterThan(6, $controls->length);
            foreach ($controls as $control) {
                $id = $control->getAttribute('id');
                $this->assertNotSame('', $id, 'control without id: '.$control->getAttribute('name'));
                $this->assertSame(1, $xpath->query('//label[@for="'.$id.'"]')->length, "no label for #{$id} ({$locale})");
            }
        }
    }

    public function test_honeypot_is_off_screen_and_hidden_from_assistive_tech(): void
    {
        $html = $this->get('/en/contact')->assertOk()->getContent();
        $xpath = $this->xpath($html);

        $input = $xpath->query('//input[@name="website"]')->item(0);
        $this->assertNotNull($input);
        $this->assertSame('-1', $input->getAttribute('tabindex'));
        $this->assertSame('off', $input->getAttribute('autocomplete'));
        $this->assertSame('', $input->getAttribute('value'));
        $this->assertSame('true', $input->parentNode->getAttribute('aria-hidden'));
        $this->assertStringContainsString('-left-[9999px]', $input->parentNode->getAttribute('class'));
        $this->assertStringNotContainsString('hidden', str_replace('overflow-hidden', '', $input->parentNode->getAttribute('class')));
        $this->assertSame(0, $xpath->query('//label[@for="'.$input->getAttribute('id').'"]')->length);
    }

    public function test_consent_is_unticked_required_and_has_no_dead_link_or_placeholder_without_a_policy(): void
    {
        foreach (self::LOCALES as $locale) {
            $xpath = $this->xpath($this->get("/{$locale}/contact")->assertOk()->getContent());
            $consent = $xpath->query('//input[@name="consent"]')->item(0);
            $this->assertNotNull($consent);
            $this->assertSame('checkbox', $consent->getAttribute('type'));
            $this->assertFalse($consent->hasAttribute('checked'));
            $this->assertTrue($consent->hasAttribute('required'));
            $this->assertSame('true', $consent->getAttribute('aria-required'));
            $consentLabel = $xpath->query('//label[@for="lead-consent"]')->item(0)->textContent;
            $this->assertStringContainsString(__('lead_form.consent.label', [], $locale), $consentLabel);
            $this->assertStringNotContainsString('PLACEHOLDER', $consentLabel);
            $this->assertSame(0, $xpath->query('//a[contains(@href,"privacy")]')->length);
            $this->assertTrue($xpath->query('//*[@data-lead-hint]')->item(0)->hasAttribute('hidden'));
        }
    }

    public function test_interest_select_is_shown_without_type_and_hidden_with_type(): void
    {
        $without = $this->xpath($this->get('/en/contact')->assertOk()->getContent());
        $this->assertSame(1, $without->query('//select[@name="interest"]')->length);
        $this->assertSame(5, $without->query('//select[@name="interest"]/option[@value!=""]')->length);
        $this->assertSame('contact', $without->query('//input[@type="hidden"][@name="type"]')->item(0)->getAttribute('value'));

        $with = $this->xpath($this->get('/en/contact?type=demo&source=card_ask')->assertOk()->getContent());
        $this->assertSame(0, $with->query('//select[@name="interest"]')->length);
        $this->assertSame('demo', $with->query('//input[@type="hidden"][@name="type"]')->item(0)->getAttribute('value'));
        $this->assertSame('card_ask', $with->query('//input[@type="hidden"][@name="source"]')->item(0)->getAttribute('value'));
    }

    public function test_heading_fits_the_type(): void
    {
        foreach (self::LOCALES as $locale) {
            foreach (['demo', 'price', 'consultation', 'startup_pilot'] as $type) {
                $this->get("/{$locale}/contact?type={$type}")->assertOk()
                    ->assertSee(e(__('lead_form.heading.'.$type, [], $locale)), false);
            }
        }
    }

    public function test_product_context_shows_an_escaped_about_line_and_hidden_ids(): void
    {
        $vendor = Vendor::factory()->create(['name' => 'Acme <Soft>', 'slug' => 'acme']);
        $product = Product::factory()->create(['vendor_id' => $vendor->id, 'name' => 'Shop "Pro"', 'slug' => 'shop-pro']);
        $edition = Edition::factory()->create(['product_id' => $product->id, 'name' => 'Standard', 'slug' => 'standard']);

        $response = $this->get('/en/contact?type=price&source=card_price&product=shop-pro&edition=standard&vendor=acme')->assertOk();
        $response->assertSee('Shop &quot;Pro&quot; (Standard) — Acme &lt;Soft&gt;', false);
        $response->assertDontSee('Acme <Soft>', false);

        $xpath = $this->xpath($response->getContent());
        $this->assertSame((string) $product->id, $xpath->query('//input[@name="product_id"]')->item(0)->getAttribute('value'));
        $this->assertSame((string) $edition->id, $xpath->query('//input[@name="edition_id"]')->item(0)->getAttribute('value'));
        $this->assertSame((string) $vendor->id, $xpath->query('//input[@name="vendor_id"]')->item(0)->getAttribute('value'));
    }

    public function test_tampered_context_falls_back_and_is_escaped(): void
    {
        $response = $this->get('/en/contact?type=bogus&source='.urlencode('<script>alert(1)</script>').'&product=missing&edition=nope&vendor[]=x')->assertOk();
        $response->assertDontSee('<script>alert(1)</script>', false);

        $xpath = $this->xpath($response->getContent());
        $this->assertSame('contact', $xpath->query('//input[@type="hidden"][@name="type"]')->item(0)->getAttribute('value'));
        $this->assertSame(0, $xpath->query('//input[@name="product_id" or @name="edition_id" or @name="vendor_id"]')->length);
        $this->assertSame(1, $xpath->query('//select[@name="interest"]')->length);
    }

    public function test_success_state_replaces_the_form(): void
    {
        foreach (self::LOCALES as $locale) {
            $response = $this->withSession(['lead_sent' => true])->get("/{$locale}/contact")->assertOk();
            $response->assertSee(__('lead_form.success.title', [], $locale))
                ->assertSee(__('lead_form.success.next_soon', [], $locale))
                ->assertDontSee('PLACEHOLDER', false)
                ->assertSee('role="status"', false)
                ->assertDontSee('<form method="post"', false)
                ->assertDontSee('name="website"', false)
                ->assertSee('id="lead-form"', false);
        }
    }

    public function test_error_state_marks_fields_and_shows_a_summary_with_links(): void
    {
        $response = $this->submit([
            'company' => 'Acme LLC', 'message' => 'Hello there', 'email' => 'a@b.test', 'stores_count' => '2-5', 'interest' => 'support',
        ])->assertOk();
        $xpath = $this->xpath($response->getContent());

        foreach (['name' => 'lead-name', 'phone' => 'lead-phone', 'consent' => 'lead-consent'] as $field => $id) {
            $control = $xpath->query('//*[@id="'.$id.'"]')->item(0);
            $this->assertSame('true', $control->getAttribute('aria-invalid'), $field);
            $this->assertSame($id.'-error', $control->getAttribute('aria-describedby'), $field);
            $this->assertSame(1, $xpath->query('//p[@id="'.$id.'-error"]')->length, $field);
            $this->assertSame(1, $xpath->query('//*[@data-lead-summary]//a[@href="#'.$id.'"]')->length, $field);
        }
        $this->assertSame('', $xpath->query('//*[@id="lead-company"]')->item(0)->getAttribute('aria-invalid'));

        $this->assertSame('Acme LLC', $xpath->query('//input[@name="company"]')->item(0)->getAttribute('value'));
        $this->assertSame('a@b.test', $xpath->query('//input[@name="email"]')->item(0)->getAttribute('value'));
        $this->assertSame('Hello there', trim($xpath->query('//textarea[@name="message"]')->item(0)->textContent));
        $this->assertSame('2-5', $xpath->query('//select[@name="stores_count"]/option[@selected]')->item(0)->getAttribute('value'));
        $this->assertSame('support', $xpath->query('//select[@name="interest"]/option[@selected]')->item(0)->getAttribute('value'));
        $this->assertFalse($xpath->query('//input[@name="consent"]')->item(0)->hasAttribute('checked'));
    }

    public function test_a_single_error_has_no_summary_and_old_consent_is_kept(): void
    {
        $xpath = $this->xpath($this->submit(['consent' => '1', 'name' => 'Ali'])->assertOk()->getContent());
        $this->assertSame('true', $xpath->query('//*[@id="lead-phone"]')->item(0)->getAttribute('aria-invalid'));
        $this->assertSame(0, $xpath->query('//*[@data-lead-summary]')->length);
        $this->assertSame('Ali', $xpath->query('//input[@name="name"]')->item(0)->getAttribute('value'));
        $this->assertTrue($xpath->query('//input[@name="consent"]')->item(0)->hasAttribute('checked'));
    }

    public function test_errors_on_hidden_fields_show_a_status_message_at_the_top(): void
    {
        $xpath = $this->xpath($this->submit([
            'name' => 'Ali', 'phone' => '+998 90 123 45 67', 'consent' => '1', 'product_id' => 999999,
        ])->assertOk()->getContent());
        $this->assertSame(1, $xpath->query('//*[@data-lead-hidden-error][@role="alert"]')->length);
    }

    public function test_contacts_block_is_hidden_until_something_is_filled_in(): void
    {
        $this->get('/en/contact')->assertOk()
            ->assertDontSee('id="contacts-title"', false)
            ->assertDontSee('href="tel:', false)
            ->assertDontSee('href="mailto:', false);
    }

    public function test_page_has_breadcrumbs(): void
    {
        $xpath = $this->xpath($this->get('/en/contact')->assertOk()->getContent());

        $this->assertSame(1, $xpath->query('//main//nav//a[@href="'.url('/en').'"]')->length);
    }

    public function test_optional_fields_are_collapsed_until_they_hold_a_value(): void
    {
        $closed = $this->xpath($this->get('/en/contact')->assertOk()->getContent());
        $this->assertFalse($closed->query('//details[@data-lead-more]')->item(0)->hasAttribute('open'));
        $this->assertSame(1, $closed->query('//details[@data-lead-more]//input[@name="email"]')->length);

        $open = $this->xpath($this->submit(['email' => 'not-an-email', 'consent' => '1'])->assertOk()->getContent());
        $this->assertTrue($open->query('//details[@data-lead-more]')->item(0)->hasAttribute('open'));
    }

    public function test_form_carries_translated_messages_for_instant_validation(): void
    {
        foreach (self::LOCALES as $locale) {
            $form = $this->xpath($this->get("/{$locale}/contact")->assertOk()->getContent())->query('//form[@data-lead-form]')->item(0);

            foreach (['name-required', 'name-min', 'phone-required', 'phone-digits', 'email'] as $key) {
                $message = $form->getAttribute('data-error-'.$key);
                $this->assertNotSame('', $message, "{$locale} {$key}");
                $this->assertStringNotContainsString('leads.', $message, "{$locale} {$key}");
                $this->assertDoesNotMatchRegularExpression('/:[a-z]/', $message, "{$locale} {$key}");
            }
        }
    }

    public function test_every_lead_form_key_exists_in_all_locales(): void
    {
        $keys = array_keys(Arr::dot(require base_path('lang/en/lead_form.php')));
        foreach (['uz', 'ru'] as $locale) {
            $this->assertSame([], array_values(array_diff($keys, array_keys(Arr::dot(require base_path("lang/{$locale}/lead_form.php"))))), $locale);
        }
    }
}
