<?php

namespace Tests\Feature;

use App\Enums\LeadType;
use App\Enums\StartupProjectStatus;
use App\Models\HardwareType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class StaticPagesTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALES = ['uz', 'ru', 'en'];

    /** @var array<string, array{type: string, sources: list<string>}> */
    private const PAGES = [
        'services' => ['type' => 'consultation', 'sources' => ['services_hero', 'services_integrations', 'services_implementation', 'services_final', 'services_header', 'services_sticky']],
        'auto-id' => ['type' => 'consultation', 'sources' => ['auto_id_hero', 'auto_id_integration', 'auto_id_service', 'auto_id_final', 'auto_id_header', 'auto_id_sticky']],
        'startup' => ['type' => 'startup_pilot', 'sources' => ['startup_hero', 'startup_final', 'startup_header', 'startup_sticky']],
    ];

    public function test_each_page_renders_in_every_locale_with_one_h1_and_meta(): void
    {
        foreach (self::LOCALES as $locale) {
            foreach (array_keys(self::PAGES) as $page) {
                $response = $this->get("/{$locale}/{$page}")->assertOk();
                $this->assertSame(1, substr_count($response->getContent(), '<h1'), "{$locale}/{$page}");
                $response->assertSee('<meta name="description"', false);
                $response->assertSee('data-hide-mobile-cta', false);
            }
        }
    }

    public function test_cta_links_carry_the_type_and_source(): void
    {
        foreach (self::LOCALES as $locale) {
            foreach (self::PAGES as $page => $config) {
                $response = $this->get("/{$locale}/{$page}")->assertOk();
                foreach ($config['sources'] as $source) {
                    $href = url("/{$locale}/contact").'?'.http_build_query(['type' => $config['type'], 'source' => $source]);
                    $response->assertSee('href="'.e($href).'"', false);
                }
            }
        }
    }

    public function test_sources_use_underscores_only(): void
    {
        foreach (self::PAGES as $config) {
            foreach ($config['sources'] as $source) {
                $this->assertMatchesRegularExpression('/^[a-z0-9_]{1,50}$/', $source);
            }
        }
    }

    public function test_services_support_and_internal_links_resolve(): void
    {
        $response = $this->get('/en/services')->assertOk();
        $response->assertSee('id="support"', false);
        $response->assertSee('id="implementation"', false);
        $response->assertSee('href="'.url('/en/auto-id').'#service"', false);
        $response->assertSee('href="'.url('/en/contact').'?'.e(http_build_query(['type' => 'contact', 'source' => 'services_support'])).'"', false);
    }

    public function test_auto_id_lists_hardware_types_with_slug_anchors(): void
    {
        HardwareType::factory()->create(['slug' => 'barcode-scanner', 'name' => ['en' => 'Barcode scanner', 'ru' => 'Сканер', 'uz' => 'Skaner']]);

        $this->get('/en/auto-id')->assertOk()
            ->assertSee('id="barcode-scanner"', false)
            ->assertSee('Barcode scanner')
            ->assertSee('Equipment we service and integrate');
        $this->get('/ru/auto-id')->assertSee('Сканер');
    }

    public function test_auto_id_without_hardware_types_has_no_empty_hardware_section(): void
    {
        $this->get('/en/auto-id')->assertOk()
            ->assertDontSee('id="hardware"', false)
            ->assertDontSee('Equipment we service and integrate')
            ->assertSee('id="integration"', false)
            ->assertSee('id="service"', false);
    }

    public function test_auto_id_has_no_price_claims(): void
    {
        $content = $this->get('/en/auto-id')->getContent();
        $this->assertDoesNotMatchRegularExpression('/UZS|[$]|in stock/i', strip_tags($content));
        $this->assertStringNotContainsString('we sell', strtolower($content));
    }

    public function test_auto_id_offers_service_and_integration_and_no_equipment_sales(): void
    {
        foreach (self::LOCALES as $locale) {
            $response = $this->get("/{$locale}/auto-id")->assertOk();
            $response->assertSee('href="#integration"', false);
            $response->assertSee(__('auto_id.integration.items.drivers.name', [], $locale));
            $response->assertDontSee('id="packages"', false);
            $response->assertDontSee('type=price', false);
        }

        $text = strtolower(strip_tags($this->get('/en/auto-id')->getContent()));
        $this->assertStringContainsString('we do not sell equipment', $text);
        $this->assertDoesNotMatchRegularExpression('/\b(supply|pick hardware|packages?|request a price)\b/', $text);
    }

    public function test_startup_shows_four_layers_twelve_projects_and_no_pill_while_statuses_are_null(): void
    {
        $this->assertCount(4, config('startup.layers'));
        $this->assertSame(12, collect(config('startup.layers'))->sum(fn (array $projects): int => count($projects)));

        foreach (self::LOCALES as $locale) {
            $response = $this->get("/{$locale}/startup")->assertOk();
            foreach (array_keys(config('startup.layers')) as $layer) {
                $response->assertSee('id="layer-'.$layer.'"', false);
                $response->assertSee('href="#layer-'.$layer.'"', false);
            }
            $this->assertSame(12, substr_count($response->getContent(), '<h4'));
            $this->assertSame(1, substr_count($response->getContent(), __('startup.badge.claude', [], $locale).'</span>'));
            foreach (StartupProjectStatus::cases() as $status) {
                $response->assertDontSee('>'.__('ui.status.'.$status->value, [], $locale).'<', false);
            }
        }
    }

    public function test_claude_badge_is_only_on_insight(): void
    {
        $claude = collect(config('startup.layers'))->flatMap(fn (array $projects): array => $projects)->filter(fn (array $project): bool => $project['claude']);

        $this->assertSame(['RSG Insight'], $claude->pluck('name')->values()->all());
    }

    public function test_a_configured_status_shows_exactly_one_pill_with_text(): void
    {
        config(['startup.layers.core.hub.status' => 'pilot']);

        foreach (self::LOCALES as $locale) {
            $content = $this->get("/{$locale}/startup")->assertOk()->getContent();
            $this->assertSame(1, substr_count($content, '>'.__('ui.status.pilot', [], $locale).'<'), $locale);
        }
    }

    public function test_configured_statuses_are_valid_enum_values(): void
    {
        foreach (config('startup.layers') as $projects) {
            foreach ($projects as $key => $project) {
                $this->assertArrayHasKey('name', $project, $key);
                $this->assertContains($project['status'], [null, ...StartupProjectStatus::values()], $key);
            }
        }

        $this->assertSame(['idea', 'in_development', 'pilot', 'live'], StartupProjectStatus::values());
        $this->assertContains(LeadType::StartupPilot->value, LeadType::values());
    }

    public function test_roadmap_has_three_phases_and_eleven_items_without_kiosk_or_dates(): void
    {
        foreach (self::LOCALES as $locale) {
            $phases = __('startup.roadmap.phases', [], $locale);
            $this->assertCount(3, $phases);
            $this->assertSame(11, collect($phases)->sum(fn (array $phase): int => count($phase['items'])));
            $this->assertStringNotContainsString('Kiosk', json_encode($phases, JSON_UNESCAPED_UNICODE));
            $this->assertDoesNotMatchRegularExpression('/\d{4}|Q[1-4]/', json_encode($phases, JSON_UNESCAPED_UNICODE));
        }
    }

    public function test_placeholders_are_absent_outside_local_and_shown_in_local(): void
    {
        foreach (self::LOCALES as $locale) {
            foreach (array_keys(self::PAGES) as $page) {
                $content = $this->get("/{$locale}/{$page}")->getContent();
                $this->assertStringNotContainsString('[PLACEHOLDER', substr($content, (int) strpos($content, '<main'), (int) strpos($content, '</main>') - (int) strpos($content, '<main')));
            }
        }

        $this->app->detectEnvironment(fn (): string => 'local');
        $this->get('/en/services')->assertSee('[PLACEHOLDER: typical duration per step]', false);
        $this->get('/en/startup')->assertSee('[PLACEHOLDER: pilot partner terms', false);
    }

    public function test_translation_keys_match_across_locales_and_have_no_placeholders(): void
    {
        foreach (['services', 'auto_id', 'startup'] as $file) {
            $keys = [];
            foreach (self::LOCALES as $locale) {
                $lines = Arr::dot(require base_path("lang/{$locale}/{$file}.php"));
                $keys[$locale] = array_keys($lines);
                sort($keys[$locale]);
                foreach ($lines as $key => $value) {
                    $this->assertNotSame('', trim((string) $value), "{$locale} {$file}.{$key}");
                    $this->assertStringNotContainsString('[PLACEHOLDER', (string) $value);
                }
            }
            $this->assertSame($keys['en'], $keys['ru'], $file.' en vs ru');
            $this->assertSame($keys['en'], $keys['uz'], $file.' en vs uz');
        }
    }

    public function test_frontol_is_named_in_one_lang_key_only(): void
    {
        $matches = collect(Arr::dot(require base_path('lang/en/startup.php')))->filter(fn ($value): bool => str_contains((string) $value, 'Frontol'));

        $this->assertCount(1, $matches);
    }

    public function test_pilot_heading_is_updated_in_the_lead_form(): void
    {
        $this->assertSame('Become a pilot partner', __('lead_form.heading.startup_pilot', [], 'en'));
    }
}
