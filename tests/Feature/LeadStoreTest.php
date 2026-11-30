<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Enums\Locale;
use App\Enums\StoresCount;
use App\Jobs\SendLeadToTelegram;
use App\Models\Category;
use App\Models\Edition;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Vendor;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LeadStoreTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/en/leads';

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'type' => 'contact',
            'name' => 'Aziz Karimov',
            'phone' => '+998 90 123-45-67',
            'consent' => '1',
            ...$overrides,
        ];
    }

    private function pageUrl(string $suffix = ''): string
    {
        return url('/en/contact').$suffix;
    }

    public function test_valid_lead_is_saved_and_the_job_is_dispatched(): void
    {
        $response = $this->from($this->pageUrl('?source=header'))->post(self::ENDPOINT, $this->payload([
            'type' => 'consultation',
            'company' => 'Test LLC',
            'email' => 'aziz@example.com',
            'stores_count' => '2-5',
            'message' => "Line one\nLine two",
            'source' => 'header',
        ]));

        $response->assertRedirect($this->pageUrl('?source=header').'#lead-form');
        $response->assertSessionHas('lead_sent', true);

        $lead = Lead::query()->sole();

        $this->assertSame(LeadType::Consultation, $lead->type);
        $this->assertSame(LeadStatus::New, $lead->status);
        $this->assertSame(Locale::En, $lead->locale);
        $this->assertSame('Aziz Karimov', $lead->name);
        $this->assertSame('+998901234567', $lead->phone);
        $this->assertSame('Test LLC', $lead->company);
        $this->assertSame('aziz@example.com', $lead->email);
        $this->assertSame(StoresCount::TwoToFive, $lead->stores_count);
        $this->assertSame("Line one\nLine two", $lead->message);
        $this->assertSame($this->pageUrl('?source=header'), $lead->source_url);
        $this->assertSame(hash('sha256', '127.0.0.1'.config('app.key')), $lead->ip_hash);
        $this->assertNull($lead->telegram_sent_at);

        Queue::assertPushed(SendLeadToTelegram::class, fn (SendLeadToTelegram $job): bool => $job->lead->is($lead));
    }

    public function test_locale_comes_from_the_url(): void
    {
        $this->post('/ru/leads', $this->payload());

        $this->assertSame(Locale::Ru, Lead::query()->sole()->locale);
    }

    public function test_json_success(): void
    {
        $this->postJson(self::ENDPOINT, $this->payload())->assertOk()->assertExactJson(['ok' => true]);

        $this->assertSame(1, Lead::query()->count());
    }

    public function test_status_and_telegram_fields_can_not_be_set_from_the_form(): void
    {
        $this->post(self::ENDPOINT, $this->payload([
            'status' => 'won',
            'telegram_sent_at' => '2026-01-01',
            'manager_note' => 'x',
            'locale' => 'ru',
        ]));

        $lead = Lead::query()->sole();

        $this->assertSame(LeadStatus::New, $lead->status);
        $this->assertNull($lead->telegram_sent_at);
        $this->assertNull($lead->manager_note);
        $this->assertSame(Locale::En, $lead->locale);
    }

    public function test_honeypot_answers_with_success_and_saves_nothing(): void
    {
        $response = $this->from($this->pageUrl())->post(self::ENDPOINT, $this->payload(['website' => 'https://spam.example']));

        $response->assertRedirect($this->pageUrl().'#lead-form');
        $response->assertSessionHas('lead_sent', true);
        $response->assertSessionHasNoErrors();

        $this->assertSame(0, Lead::query()->count());
        Queue::assertNothingPushed();
    }

    public function test_honeypot_wins_over_invalid_data(): void
    {
        $response = $this->from($this->pageUrl())->post(self::ENDPOINT, [
            'website' => 'bot',
            'phone' => ['not', 'a', 'string'],
            'product_id' => 999999,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('lead_sent', true);

        $this->postJson(self::ENDPOINT, ['website' => 'bot'])->assertOk()->assertExactJson(['ok' => true]);

        $this->assertSame(0, Lead::query()->count());
        Queue::assertNothingPushed();
    }

    public function test_honeypot_does_not_use_up_the_limit(): void
    {
        foreach (range(1, 7) as $attempt) {
            $this->postJson(self::ENDPOINT, ['website' => 'bot'])->assertOk();
        }

        $this->postJson(self::ENDPOINT, $this->payload())->assertOk();

        $this->assertSame(1, Lead::query()->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_input_is_refused(array $overrides, string $field): void
    {
        $response = $this->from($this->pageUrl('?source=header'))->post(self::ENDPOINT, $this->payload($overrides));

        $response->assertRedirect($this->pageUrl('?source=header').'#lead-form');
        $response->assertSessionHasErrors($field);

        $this->assertSame(0, Lead::query()->count());
        Queue::assertNothingPushed();
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'no type' => [['type' => null], 'type'],
            'unknown type' => [['type' => 'vip'], 'type'],
            'array type' => [['type' => ['demo']], 'type'],
            'unknown interest' => [['interest' => 'magic'], 'interest'],
            'array interest' => [['interest' => ['software']], 'interest'],
            'no name' => [['name' => ''], 'name'],
            'short name' => [['name' => 'A'], 'name'],
            'long name' => [['name' => str_repeat('a', 101)], 'name'],
            'array name' => [['name' => ['Aziz']], 'name'],
            'name of control characters' => [['name' => "\x01\x02"], 'name'],
            'no phone' => [['phone' => ''], 'phone'],
            'array phone' => [['phone' => ['998901234567']], 'phone'],
            'letters in phone' => [['phone' => '90 123 CALL 45'], 'phone'],
            'phone of 8 digits' => [['phone' => '90 123 45'.'6'], 'phone'],
            'phone of 16 digits' => [['phone' => str_repeat('1', 16)], 'phone'],
            'phone input of 33 chars' => [['phone' => str_repeat('1 ', 16).'1'], 'phone'],
            'long company' => [['company' => str_repeat('a', 121)], 'company'],
            'array company' => [['company' => ['a']], 'company'],
            'bad email' => [['email' => 'nope'], 'email'],
            'long email' => [['email' => str_repeat('a', 250).'@example.com'], 'email'],
            'unknown stores count' => [['stores_count' => '7'], 'stores_count'],
            'long message' => [['message' => str_repeat('a', 1501)], 'message'],
            'array message' => [['message' => ['a']], 'message'],
            'text product id' => [['product_id' => 'abc'], 'product_id'],
            'array product id' => [['product_id' => [1]], 'product_id'],
            'unknown product' => [['product_id' => 999999], 'product_id'],
            'unknown edition' => [['edition_id' => 999999], 'edition_id'],
            'unknown vendor' => [['vendor_id' => 999999], 'vendor_id'],
            'no consent' => [['consent' => null], 'consent'],
            'refused consent' => [['consent' => '0'], 'consent'],
        ];
    }

    public function test_consent_is_required_when_the_field_is_absent(): void
    {
        $payload = $this->payload();
        unset($payload['consent']);

        $this->post(self::ENDPOINT, $payload)->assertSessionHasErrors('consent');

        $this->assertSame(0, Lead::query()->count());
    }

    public function test_message_length_limit_counts_characters(): void
    {
        $this->post(self::ENDPOINT, $this->payload(['message' => str_repeat('я', 1500)]))->assertSessionHasNoErrors();

        $this->assertSame(1, Lead::query()->count());
    }

    public function test_json_validation_failure_is_a_standard_422(): void
    {
        $this->postJson(self::ENDPOINT, $this->payload(['name' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_every_validation_message_is_translated(): void
    {
        $product = Product::factory()->create();
        $otherEdition = Edition::factory()->create();

        $invalid = [
            'type' => ['validation.type', 'nope'],
            'interest' => ['validation.interest', 'nope'],
            'stores_count' => ['validation.stores_count', 'nope'],
            'email' => ['validation.email', 'nope'],
            'consent' => ['validation.consent', '0'],
        ];

        foreach (Locale::values() as $locale) {
            app()->setLocale($locale);

            $name = __('leads.attributes.name');
            $phone = __('leads.attributes.phone');
            $company = __('leads.attributes.company');

            $this->assertNotSame('leads.limit.message', __('leads.limit.message'));

            foreach ($invalid as $field => [$key, $value]) {
                $this->post("/{$locale}/leads", $this->payload([$field => $value]))
                    ->assertSessionHasErrors([$field => __('leads.'.$key)]);
            }

            $cases = [
                [['name' => ''], 'name', __('leads.validation.required', ['attribute' => $name])],
                [['name' => ['a']], 'name', __('leads.validation.string', ['attribute' => $name])],
                [['name' => 'A'], 'name', __('leads.validation.min', ['attribute' => $name, 'min' => 2])],
                [['name' => str_repeat('a', 101)], 'name', __('leads.validation.max', ['attribute' => $name, 'max' => 100])],
                [['company' => str_repeat('a', 121)], 'company', __('leads.validation.max', ['attribute' => $company, 'max' => 120])],
                [['phone' => ''], 'phone', __('leads.validation.required', ['attribute' => $phone])],
                [['phone' => 'abc'], 'phone', __('leads.validation.phone_format')],
                [['phone' => '123'], 'phone', __('leads.validation.phone_digits', ['min' => 9, 'max' => 15])],
                [['product_id' => 'abc'], 'product_id', __('leads.validation.product_unavailable')],
                [['product_id' => 999999], 'product_id', __('leads.validation.product_unavailable')],
                [['edition_id' => 'abc'], 'edition_id', __('leads.validation.edition_unavailable')],
                [['edition_id' => 999999], 'edition_id', __('leads.validation.edition_unavailable')],
                [['vendor_id' => 'abc'], 'vendor_id', __('leads.validation.vendor_unavailable')],
                [['vendor_id' => 999999], 'vendor_id', __('leads.validation.vendor_unavailable')],
                [['product_id' => $product->id, 'edition_id' => $otherEdition->id], 'edition_id', __('leads.validation.edition_mismatch')],
            ];

            foreach ($cases as [$overrides, $field, $message]) {
                $this->assertDoesNotMatchRegularExpression('/:(attribute|min|max)/', (string) $message);

                $this->post("/{$locale}/leads", $this->payload($overrides))->assertSessionHasErrors([$field => $message]);
            }
        }
    }

    public function test_lead_translations_have_the_same_keys_in_every_locale(): void
    {
        $keys = fn (string $locale): array => array_keys(array_merge(
            require lang_path("{$locale}/leads.php"),
            ...array_values(require lang_path("{$locale}/leads.php")),
        ));

        $this->assertSame($keys('en'), $keys('ru'));
        $this->assertSame($keys('en'), $keys('uz'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function phones(): array
    {
        return [
            'nine digits' => ['90 123 45 67', '+998901234567'],
            'nine digits in brackets' => ['(90) 123-45-67', '+998901234567'],
            'with 998' => ['998901234567', '+998901234567'],
            'with plus' => ['+998.90.123.45.67', '+998901234567'],
            'foreign' => ['+7 916 123 45 67', '+79161234567'],
            'fifteen digits' => ['123456789012345', '+123456789012345'],
        ];
    }

    #[DataProvider('phones')]
    public function test_phone_is_stored_normalized(string $typed, string $stored): void
    {
        $this->post(self::ENDPOINT, $this->payload(['phone' => $typed]))->assertSessionHasNoErrors();

        $this->assertSame($stored, Lead::query()->sole()->phone);
        $this->assertSame($stored, PhoneNumber::normalize($typed));
    }

    public function test_control_characters_are_removed(): void
    {
        $this->post(self::ENDPOINT, $this->payload([
            'name' => "Aziz\r\nKarimov\x00",
            'company' => "Test\x07\nLLC",
            'message' => "One\r\nTwo\tThree\x00\x1F\x7F\u{85}",
        ]))->assertSessionHasNoErrors();

        $lead = Lead::query()->sole();

        $this->assertSame('AzizKarimov', $lead->name);
        $this->assertSame('TestLLC', $lead->company);
        $this->assertSame("One\nTwo\tThree", $lead->message);
    }

    public function test_text_of_only_control_characters_becomes_empty(): void
    {
        $this->post(self::ENDPOINT, $this->payload(['company' => "\x01", 'message' => "\x02\n"]))->assertSessionHasNoErrors();

        $lead = Lead::query()->sole();

        $this->assertNull($lead->company);
        $this->assertNull($lead->message);
    }

    public function test_invalid_utf8_does_not_crash(): void
    {
        $this->post(self::ENDPOINT, $this->payload([
            'name' => "Aziz\xFF Karimov",
            'company' => "Test\xC3",
            'message' => "Hello\xFF",
        ]))->assertSessionHasNoErrors();

        $lead = Lead::query()->sole();

        $this->assertTrue(mb_check_encoding($lead->name.$lead->company.$lead->message, 'UTF-8'));
        $this->assertStringStartsWith('Aziz', $lead->name);

        $this->post(self::ENDPOINT, $this->payload(['phone' => "90\xFF1234567"]))->assertSessionHasErrors('phone');
        $this->post(self::ENDPOINT, $this->payload(['email' => "a\xFF@example.com"]))->assertRedirect();
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function junkSources(): array
    {
        return [
            'capitals' => ['Header'],
            'spaces' => ['a b'],
            'markup' => ['<script>'],
            'too long' => [str_repeat('a', 51)],
            'array' => [['header']],
        ];
    }

    #[DataProvider('junkSources')]
    public function test_invalid_source_is_dropped_not_refused(mixed $source): void
    {
        $this->post(self::ENDPOINT, $this->payload(['source' => $source]))->assertSessionHasNoErrors();

        $this->assertNull(Lead::query()->sole()->utm);
    }

    public function test_vendor_is_derived_from_the_product_not_from_input(): void
    {
        $product = Product::factory()->create();
        $otherVendor = Vendor::factory()->create();

        $this->post(self::ENDPOINT, $this->payload(['product_id' => $product->id, 'vendor_id' => $otherVendor->id]))
            ->assertSessionHasNoErrors();

        $lead = Lead::query()->sole();

        $this->assertSame($product->id, $lead->product_id);
        $this->assertSame($product->vendor_id, $lead->vendor_id);
    }

    public function test_product_and_vendor_are_derived_from_the_edition(): void
    {
        $edition = Edition::factory()->create();
        $otherVendor = Vendor::factory()->create();

        $this->post(self::ENDPOINT, $this->payload(['edition_id' => $edition->id, 'vendor_id' => $otherVendor->id]))
            ->assertSessionHasNoErrors();

        $lead = Lead::query()->sole();

        $this->assertSame($edition->id, $lead->edition_id);
        $this->assertSame($edition->product_id, $lead->product_id);
        $this->assertSame($edition->product->vendor_id, $lead->vendor_id);
    }

    public function test_vendor_from_input_is_kept_when_there_is_no_product(): void
    {
        $vendor = Vendor::factory()->create();

        $this->post(self::ENDPOINT, $this->payload(['vendor_id' => $vendor->id]))->assertSessionHasNoErrors();

        $this->assertSame($vendor->id, Lead::query()->sole()->vendor_id);
    }

    public function test_edition_of_another_product_is_refused(): void
    {
        $product = Product::factory()->create();
        $edition = Edition::factory()->create();

        $this->post(self::ENDPOINT, $this->payload(['product_id' => $product->id, 'edition_id' => $edition->id]))
            ->assertSessionHasErrors(['edition_id' => __('leads.validation.edition_mismatch', [], 'en')]);

        $this->assertSame(0, Lead::query()->count());
    }

    /**
     * @return array<string, array{\Closure(): Product}>
     */
    public static function hiddenProducts(): array
    {
        return [
            'draft' => [fn () => Product::factory()->draft()->create()],
            'archived' => [fn () => Product::factory()->archived()->create()],
            'scheduled' => [fn () => Product::factory()->scheduled()->create()],
            'inactive vendor' => [fn () => Product::factory()->for(Vendor::factory()->inactive())->create()],
            'inactive category' => [fn () => Product::factory()->for(Category::factory()->state(['is_active' => false]))->create()],
            'soft deleted' => [function () {
                $product = Product::factory()->create();
                $product->delete();

                return $product;
            }],
        ];
    }

    /**
     * @param  \Closure(): Product  $makeProduct
     */
    #[DataProvider('hiddenProducts')]
    public function test_product_hidden_from_the_site_is_refused(\Closure $makeProduct): void
    {
        $product = $makeProduct();
        $edition = Edition::factory()->for($product)->create();

        $this->post(self::ENDPOINT, $this->payload(['product_id' => $product->id]))
            ->assertSessionHasErrors(['product_id' => __('leads.validation.product_unavailable', [], 'en')]);

        $this->post(self::ENDPOINT, $this->payload(['edition_id' => $edition->id]))
            ->assertSessionHasErrors(['edition_id' => __('leads.validation.edition_unavailable', [], 'en')]);

        $this->assertSame(0, Lead::query()->count());
    }

    public function test_inactive_vendor_is_refused(): void
    {
        $vendor = Vendor::factory()->inactive()->create();

        $this->post(self::ENDPOINT, $this->payload(['vendor_id' => $vendor->id]))
            ->assertSessionHasErrors(['vendor_id' => __('leads.validation.vendor_unavailable', [], 'en')]);

        $this->assertSame(0, Lead::query()->count());
    }

    /**
     * @return array<string, array{string, LeadType, string}>
     */
    public static function interests(): array
    {
        return [
            'software' => ['software', LeadType::Consultation, 'Software'],
            'development' => ['development', LeadType::Contact, 'Development'],
            'auto id' => ['auto_id', LeadType::Contact, 'Auto-ID'],
            'support' => ['support', LeadType::Contact, 'Support'],
            'startup pilot' => ['startup_pilot', LeadType::StartupPilot, 'Startup pilot'],
        ];
    }

    #[DataProvider('interests')]
    public function test_interest_decides_the_type_and_prefixes_the_message(string $interest, LeadType $type, string $label): void
    {
        $this->post('/ru/leads', $this->payload(['type' => 'contact', 'interest' => $interest, 'message' => 'Здравствуйте']))
            ->assertSessionHasNoErrors();

        $lead = Lead::query()->sole();

        $this->assertSame($type, $lead->type);
        $this->assertSame("Interest: {$label}\n\nЗдравствуйте", $lead->message);
    }

    public function test_interest_without_a_message(): void
    {
        $this->post(self::ENDPOINT, $this->payload(['interest' => 'software']))->assertSessionHasNoErrors();

        $this->assertSame('Interest: Software', Lead::query()->sole()->message);
    }

    public function test_cta_source_and_utm_are_saved(): void
    {
        $this->get('/en/solutions?utm_source=google&utm_medium=cpc&utm_campaign=spring&utm_term=pos&utm_content=ad1&utm_other=x');

        $this->post(self::ENDPOINT, $this->payload(['source' => 'card_price']))->assertSessionHasNoErrors();

        $this->assertSame([
            'utm_source' => 'google',
            'utm_medium' => 'cpc',
            'utm_campaign' => 'spring',
            'utm_term' => 'pos',
            'utm_content' => 'ad1',
            'cta_source' => 'card_price',
        ], Lead::query()->sole()->utm);
    }

    public function test_utm_is_null_without_campaign_or_source(): void
    {
        $this->post(self::ENDPOINT, $this->payload());

        $this->assertNull(Lead::query()->sole()->utm);
    }

    public function test_new_utm_visit_overwrites_and_a_plain_visit_leaves_it_alone(): void
    {
        $this->get('/en/solutions?utm_source=google&utm_campaign=one');
        $this->get('/en/vendors?utm_source=meta');

        $this->assertSame(['utm_source' => 'meta'], session('lead_utm'));

        $this->get('/en/vendors');

        $this->assertSame(['utm_source' => 'meta'], session('lead_utm'));
    }

    public function test_utm_keeps_only_valid_strings_and_caps_their_length(): void
    {
        $long = str_repeat('я', 150);

        $this->get('/en/vendors?utm_source[]=array&utm_medium=&utm_term=%FF&utm_campaign='.urlencode($long));

        $this->assertSame(['utm_campaign' => str_repeat('я', 100)], session('lead_utm'));
    }

    public function test_utm_is_not_taken_from_a_post(): void
    {
        $this->post(self::ENDPOINT.'?utm_source=post', $this->payload());

        $this->assertNull(session('lead_utm'));
        $this->assertNull(Lead::query()->sole()->utm);
    }

    public function test_source_url_keeps_a_page_of_this_site(): void
    {
        $url = url('/en/products/pos-lite?x=1');

        $this->from($url)->post(self::ENDPOINT, $this->payload());

        $this->assertSame($url, Lead::query()->sole()->source_url);
    }

    public function test_source_url_is_capped(): void
    {
        $this->from($this->pageUrl('?q='.str_repeat('a', 3000)))->post(self::ENDPOINT, $this->payload());

        $this->assertSame(2048, mb_strlen(Lead::query()->sole()->source_url));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function foreignReferers(): array
    {
        return [
            'other host' => ['https://evil.example/page'],
            'host in user info' => ['http://localhost@evil.example/page'],
            'other scheme' => ['ftp://evil.example/page'],
            'script' => ['javascript:alert(1)'],
            'protocol relative' => ['//evil.example/page'],
            'backslash' => ['https://evil.example\\@localhost/page'],
        ];
    }

    #[DataProvider('foreignReferers')]
    public function test_foreign_referer_falls_back_to_the_contact_page(string $referer): void
    {
        $response = $this->withHeader('referer', $referer)->post(self::ENDPOINT, $this->payload());

        $response->assertRedirect($this->pageUrl().'#lead-form');

        $this->assertSame($this->pageUrl(), Lead::query()->sole()->source_url);
    }

    public function test_foreign_referer_is_not_followed_after_a_validation_failure(): void
    {
        $this->withHeader('referer', 'https://evil.example/page')
            ->post(self::ENDPOINT, $this->payload(['name' => '']))
            ->assertRedirect($this->pageUrl().'#lead-form');
    }

    public function test_missing_referer_falls_back_to_the_contact_page(): void
    {
        $this->post(self::ENDPOINT, $this->payload())->assertRedirect($this->pageUrl().'#lead-form');

        $this->assertSame($this->pageUrl(), Lead::query()->sole()->source_url);
    }

    public function test_sixth_saved_lead_gets_429_in_json(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->postJson(self::ENDPOINT, $this->payload())->assertOk();
        }

        $this->postJson('/ru/leads', $this->payload())
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertExactJson(['ok' => false, 'message' => __('leads.limit.message', [], 'ru')]);

        $this->assertSame(5, Lead::query()->count());
        Queue::assertPushed(SendLeadToTelegram::class, 5);
    }

    public function test_sixth_saved_lead_gets_the_limit_page(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post(self::ENDPOINT, $this->payload());
        }

        $response = $this->post('/ru/leads', $this->payload());

        $response->assertStatus(429);
        $response->assertViewIs('pages.lead-limited');
        $response->assertSee(__('leads.limit.message', [], 'ru'));

        $this->assertSame(5, Lead::query()->count());
    }

    public function test_limit_page_links_languages_to_a_page_that_answers_get(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post(self::ENDPOINT, $this->payload());
        }

        $html = $this->post(self::ENDPOINT, $this->payload())->getContent();

        $this->assertStringContainsString('hreflang="ru" href="'.url('/ru/contact').'"', $html);
        $this->assertStringNotContainsString(url('/ru/leads'), $html);
    }

    public function test_typos_do_not_use_up_the_limit(): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->post(self::ENDPOINT, $this->payload(['phone' => 'typo']))->assertSessionHasErrors('phone');
        }

        foreach (range(1, 5) as $attempt) {
            $this->postJson(self::ENDPOINT, $this->payload())->assertOk();
        }

        $this->assertSame(5, Lead::query()->count());
    }

    public function test_limit_is_per_ip(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->postJson(self::ENDPOINT, $this->payload())->assertOk();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])
            ->postJson(self::ENDPOINT, $this->payload())
            ->assertOk();
    }

    public function test_limit_expires_after_an_hour(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->postJson(self::ENDPOINT, $this->payload())->assertOk();
        }

        $this->travel(61)->minutes();

        $this->postJson(self::ENDPOINT, $this->payload())->assertOk();
    }

    public function test_limiter_key_does_not_contain_the_raw_ip(): void
    {
        $this->postJson(self::ENDPOINT, $this->payload())->assertOk();

        $this->assertTrue(Cache::has('lead:'.sha1('127.0.0.1')));
        $this->assertFalse(Cache::has('lead:127.0.0.1'));
    }

    public function test_contact_page_passes_the_context_to_the_view(): void
    {
        $edition = Edition::factory()->create();
        $product = $edition->product;

        $response = $this->get("/en/contact?type=price&source=card_price&product={$product->slug}&edition={$edition->slug}");

        $response->assertOk();
        $response->assertViewIs('pages.contact');
        $response->assertViewHas('context', fn ($context): bool => $context->type === LeadType::Price
            && $context->source === 'card_price'
            && $context->product->is($product)
            && $context->edition->is($edition)
            && $context->vendor->is($product->vendor));
    }

    public function test_contact_page_survives_junk_query_values(): void
    {
        $this->get('/en/contact?type[]=a&source[]=b&product[]=c&edition[x]=d&vendor[]=e')->assertOk();
        $this->get('/en/contact?type=nope&source=%3Cb%3E&product=missing&edition=missing&vendor=missing')->assertOk();
        $this->get('/en/contact?product=%FF&vendor=%FF&type=%FF&source=%FF')->assertOk();
    }
}
