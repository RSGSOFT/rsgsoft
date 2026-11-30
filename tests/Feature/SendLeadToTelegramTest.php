<?php

namespace Tests\Feature;

use App\Enums\LeadType;
use App\Enums\Locale;
use App\Enums\StoresCount;
use App\Jobs\SendLeadToTelegram;
use App\Models\Edition;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\TelegramLeadMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;
use Throwable;

class SendLeadToTelegramTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = '123456:SECRET-BOT-TOKEN';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        config([
            'services.telegram.bot_token' => self::TOKEN,
            'services.telegram.chat_ids' => ['111', '222'],
        ]);
    }

    private function runJob(Lead $lead): void
    {
        (new SendLeadToTelegram($lead->fresh()))->handle(app(TelegramLeadMessage::class));
    }

    private function jobFailure(Lead $lead): Throwable
    {
        try {
            $this->runJob($lead);
        } catch (Throwable $exception) {
            return $exception;
        }

        $this->fail('The job was expected to throw.');
    }

    public function test_retry_settings(): void
    {
        $job = new SendLeadToTelegram(Lead::factory()->create());

        $this->assertSame(3, $job->tries);
        $this->assertSame([10, 60, 300], $job->backoff);
    }

    public function test_database_queue_payload_keeps_the_retry_settings_and_holds_no_token(): void
    {
        config(['queue.default' => 'database']);

        SendLeadToTelegram::dispatch(Lead::factory()->create());

        $rawPayload = DB::table('jobs')->sole()->payload;
        $payload = json_decode($rawPayload, true);

        $this->assertSame(3, $payload['maxTries']);
        $this->assertSame('10,60,300', $payload['backoff']);
        $this->assertStringNotContainsString(self::TOKEN, $rawPayload);
    }

    public function test_it_sends_to_every_chat_and_marks_the_lead(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

        $lead = Lead::factory()->create();

        $this->runJob($lead);

        Http::assertSentCount(2);

        foreach (['111', '222'] as $chatId) {
            Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.telegram.org/bot'.self::TOKEN.'/sendMessage'
                && $request->isForm()
                && $request['chat_id'] === $chatId
                && $request['parse_mode'] === 'HTML'
                && (bool) $request['disable_web_page_preview'] === true);
        }

        $this->assertNotNull($lead->fresh()->telegram_sent_at);
    }

    public function test_already_sent_lead_is_skipped(): void
    {
        Http::fake();

        $this->runJob(Lead::factory()->sentToTelegram()->create());

        Http::assertNothingSent();
    }

    public function test_missing_token_means_no_http_and_a_warning(): void
    {
        Http::fake();
        Log::spy();
        config(['services.telegram.bot_token' => null]);

        $lead = Lead::factory()->create();

        $this->runJob($lead);

        Http::assertNothingSent();
        Log::shouldHaveReceived('warning')->once();
        $this->assertNull($lead->fresh()->telegram_sent_at);
    }

    public function test_missing_chat_ids_mean_no_http_and_a_warning(): void
    {
        Http::fake();
        Log::spy();
        config(['services.telegram.chat_ids' => []]);

        $lead = Lead::factory()->create();

        $this->runJob($lead);

        Http::assertNothingSent();
        Log::shouldHaveReceived('warning')->once();
        $this->assertNull($lead->fresh()->telegram_sent_at);
    }

    public function test_telegram_error_throws_so_the_job_retries(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false], 500)]);

        $lead = Lead::factory()->create();

        $failure = $this->jobFailure($lead);

        $this->assertInstanceOf(RuntimeException::class, $failure);
        $this->assertStringContainsString((string) $lead->id, $failure->getMessage());
        $this->assertStringContainsString('500', $failure->getMessage());
        $this->assertNull($lead->fresh()->telegram_sent_at);
    }

    public function test_token_never_appears_in_the_thrown_exception(): void
    {
        $url = 'https://api.telegram.org/bot'.self::TOKEN.'/sendMessage';

        Http::fake(fn () => throw new ConnectionException("cURL error 28: timed out for {$url}"));

        $lead = Lead::factory()->create();

        $failure = $this->jobFailure($lead);

        $this->assertInstanceOf(RuntimeException::class, $failure);
        $this->assertNull($failure->getPrevious());
        $this->assertStringNotContainsString(self::TOKEN, $failure->getMessage());
        $this->assertStringNotContainsString(self::TOKEN, (string) $failure);
        $this->assertStringNotContainsString(substr(self::TOKEN, 0, 10), $failure->getTraceAsString());
        $this->assertStringContainsString((string) $lead->id, $failure->getMessage());
    }

    public function test_any_other_error_during_the_call_is_replaced_too(): void
    {
        Http::fake(fn () => throw new \LogicException('boom '.self::TOKEN));

        $failure = $this->jobFailure(Lead::factory()->create());

        $this->assertNull($failure->getPrevious());
        $this->assertStringNotContainsString(self::TOKEN, (string) $failure);
    }

    public function test_retry_does_not_resend_to_chats_that_succeeded(): void
    {
        $isChatDown = true;

        Http::fake(function (Request $request) use (&$isChatDown) {
            return $request['chat_id'] === '222' && $isChatDown
                ? Http::response(['ok' => false], 403)
                : Http::response(['ok' => true]);
        });

        $lead = Lead::factory()->create();

        $this->assertInstanceOf(RuntimeException::class, $this->jobFailure($lead));
        $this->assertNull($lead->fresh()->telegram_sent_at);

        $isChatDown = false;

        $this->runJob($lead);

        $sentTo = Http::recorded()->map(fn (array $pair): string => $pair[0]['chat_id'])->all();

        $this->assertSame(['111', '222', '222'], $sentTo);
        $this->assertNotNull($lead->fresh()->telegram_sent_at);
    }

    public function test_a_broken_first_chat_does_not_keep_the_lead_from_the_others(): void
    {
        Http::fake(fn (Request $request) => $request['chat_id'] === '111'
            ? Http::response(['ok' => false], 403)
            : Http::response(['ok' => true]));

        $this->assertInstanceOf(RuntimeException::class, $this->jobFailure(Lead::factory()->create()));

        Http::assertSent(fn (Request $request): bool => $request['chat_id'] === '222');
    }

    public function test_message_holds_all_the_lead_details_in_english(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-05 10:30:00', 'UTC'));
        app()->setLocale('ru');

        $edition = Edition::factory()
            ->for(Product::factory()->for(Vendor::factory()->state(['name' => 'Acme']))->state(['name' => 'POS Lite']))
            ->state(['name' => 'Start'])
            ->create();

        $lead = Lead::factory()->forEdition($edition)->create([
            'type' => LeadType::Demo,
            'name' => 'Aziz',
            'phone' => '+998901234567',
            'company' => 'Test LLC',
            'stores_count' => StoresCount::TwoToFive,
            'locale' => Locale::Ru,
            'message' => 'Hello',
            'source_url' => 'https://soft.rsg.uz/ru/contact',
            'utm' => ['cta_source' => 'card_price'],
        ]);

        $this->assertSame(implode("\n", [
            '🆕 <b>Demo request</b> · soft.rsg.uz',
            'Product: <b>POS Lite</b> (Start) — Acme',
            'Name: Aziz',
            'Phone: +998901234567',
            'Company: Test LLC',
            'Stores: 2–5 stores',
            'Language: RU',
            'Message:',
            'Hello',
            'Source: card_price',
            'Page: https://soft.rsg.uz/ru/contact',
            'Admin: '.route('admin.leads.edit', $lead),
            '🕒 05.11.2026 15:30',
        ]), app(TelegramLeadMessage::class)->build($lead));

        Carbon::setTestNow();
    }

    public function test_message_of_a_bare_lead_uses_dashes_and_leaves_out_empty_lines(): void
    {
        $lead = Lead::factory()->create(['company' => null, 'stores_count' => null, 'message' => null, 'utm' => null]);

        $text = app(TelegramLeadMessage::class)->build($lead);

        $this->assertStringContainsString("Company: —\nStores: —", $text);
        $this->assertStringContainsString("Message:\n—", $text);
        $this->assertStringNotContainsString('Product:', $text);
        $this->assertStringNotContainsString('Vendor:', $text);
        $this->assertStringNotContainsString('Source:', $text);
    }

    public function test_message_names_the_vendor_when_there_is_no_product(): void
    {
        $vendor = Vendor::factory()->create(['name' => 'Acme']);
        $lead = Lead::factory()->create(['vendor_id' => $vendor->id]);

        $this->assertStringContainsString("\nVendor: <b>Acme</b>\n", app(TelegramLeadMessage::class)->build($lead));
    }

    public function test_every_user_value_is_escaped(): void
    {
        $evil = '<b>x</b>&"';
        $escaped = e($evil);

        $vendor = Vendor::factory()->create(['name' => $evil]);
        $product = Product::factory()->for($vendor)->create(['name' => $evil]);
        $edition = Edition::factory()->for($product)->create(['name' => $evil]);

        $lead = Lead::factory()->forEdition($edition)->create([
            'name' => $evil,
            'phone' => '+998<i>',
            'company' => $evil,
            'message' => $evil,
            'source_url' => 'https://soft.rsg.uz/?a=<b>',
            'utm' => ['cta_source' => $evil],
        ]);

        $text = app(TelegramLeadMessage::class)->build($lead);

        $this->assertStringContainsString("Product: <b>{$escaped}</b> ({$escaped}) — {$escaped}", $text);
        $this->assertStringContainsString("Name: {$escaped}", $text);
        $this->assertStringContainsString('Phone: +998&lt;i&gt;', $text);
        $this->assertStringContainsString("Company: {$escaped}", $text);
        $this->assertStringContainsString("Message:\n{$escaped}", $text);
        $this->assertStringContainsString("Source: {$escaped}", $text);
        $this->assertStringContainsString('Page: https://soft.rsg.uz/?a=&lt;b&gt;', $text);
        $this->assertStringNotContainsString('<i>', $text);
        $this->assertStringNotContainsString('<b>x', $text);
    }

    public function test_page_is_capped_in_the_message(): void
    {
        $lead = Lead::factory()->create(['source_url' => 'https://soft.rsg.uz/'.str_repeat('a', 900)]);

        $text = app(TelegramLeadMessage::class)->build($lead);

        $this->assertMatchesRegularExpression('~\nPage: \S{500}\n~', $text);
    }

    public function test_telegram_failure_with_a_sync_queue_does_not_reach_the_visitor(): void
    {
        Exceptions::fake();
        Http::fake(fn () => throw new ConnectionException('failed for bot'.self::TOKEN));

        $response = $this->from(url('/en/contact'))->post('/en/leads', [
            'type' => 'contact',
            'name' => 'Aziz',
            'phone' => '901234567',
            'consent' => '1',
        ]);

        $response->assertRedirect(url('/en/contact').'#lead-form');
        $response->assertSessionHas('lead_sent', true);

        $this->assertNull(Lead::query()->sole()->telegram_sent_at);

        Exceptions::assertReported(fn (RuntimeException $exception): bool => ! str_contains((string) $exception, self::TOKEN));
    }

    public function test_dispatch_failure_does_not_reach_the_visitor(): void
    {
        Exceptions::fake();
        config(['queue.default' => 'missing-connection']);

        $this->postJson('/en/leads', [
            'type' => 'contact',
            'name' => 'Aziz',
            'phone' => '901234567',
            'consent' => '1',
        ])->assertOk()->assertExactJson(['ok' => true]);

        $this->assertSame(1, Lead::query()->count());

        Exceptions::assertReportedCount(1);
    }
}
