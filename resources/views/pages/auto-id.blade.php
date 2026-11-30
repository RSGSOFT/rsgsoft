@php
    use App\Enums\LeadType;
    use App\Support\LeadLink;

    $consultation = fn (string $source): string => LeadLink::to(LeadType::Consultation, $source);
    $crumbs = [['label' => __('ui.nav.home'), 'url' => route('home')], ['label' => __('ui.nav.auto_id'), 'url' => null]];
    $bands = 'scroll-mt-20 border-t border-line py-13 md:py-18 lg:py-22';
    $hasHardware = $hardwareTypes !== [];
@endphp
<x-layouts.app :title="__('auto_id.meta.title')" :description="__('auto_id.meta.description')"
               :headerCta="['label' => __('ui.cta.consultation'), 'href' => $consultation('auto_id_header'), 'variant' => 'ghost']">
    <x-slot:mobileCta>
        <x-button :href="$consultation('auto_id_sticky')" full>{{ __('ui.cta.consultation') }}</x-button>
    </x-slot:mobileCta>

    <x-page-hero :crumbs="$crumbs" :eyebrow="__('auto_id.hero.eyebrow')" :title="__('auto_id.hero.title')" :accent="__('auto_id.hero.accent')" :lead="__('auto_id.hero.lead')">
        <x-button :href="$consultation('auto_id_hero')">{{ __('ui.cta.consultation') }}</x-button>
        <x-button href="#integration" variant="ghost">{{ __('auto_id.hero.secondary') }}</x-button>
    </x-page-hero>

    @if ($hasHardware)
        <section id="hardware" class="{{ $bands }}">
            <div class="mx-auto max-w-[1160px] px-4">
                <x-section-header marker :eyebrow="__('auto_id.hardware.eyebrow')" :title="__('auto_id.hardware.title')" />
                <ul class="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4">
                    @foreach ($hardwareTypes as $type)
                        <x-card tag="li" id="{{ $type['slug'] }}" class="scroll-mt-20"><h3 class="break-words">{{ $type['name'] }}</h3></x-card>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <section id="integration" @class(['band-surface bg-surface', $bands])>
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header marker :eyebrow="__('auto_id.integration.eyebrow')" :title="__('auto_id.integration.title')" :lead="__('auto_id.integration.lead')" />
            <ul class="grid gap-3 md:grid-cols-2 md:gap-4">
                @foreach (['connect', 'drivers'] as $item)
                    <x-card tag="li">
                        <h3>{{ __('auto_id.integration.items.'.$item.'.name') }}</h3>
                        <p class="text-muted">{{ __('auto_id.integration.items.'.$item.'.text') }}</p>
                    </x-card>
                @endforeach
            </ul>
            @env('local')
                <x-card class="mt-4 border-dashed"><p class="tag">[PLACEHOLDER: device types, brands and systems we integrate and write drivers for]</p></x-card>
            @endenv
            <div data-hide-mobile-cta class="mt-6 grid md:flex">
                <x-button :href="$consultation('auto_id_integration')" variant="ghost">{{ __('auto_id.integration.cta') }}</x-button>
            </div>
        </div>
    </section>

    <section id="service" @class([$bands])>
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header marker :eyebrow="__('auto_id.service.eyebrow')" :title="__('auto_id.service.title')" />
            <ul class="grid gap-3 md:grid-cols-2 md:gap-4">
                @foreach (['setup', 'repair'] as $item)
                    <x-card tag="li">
                        <h3>{{ __('auto_id.service.'.$item.'.title') }}</h3>
                        <p class="text-muted">{{ __('auto_id.service.'.$item.'.text') }}</p>
                    </x-card>
                @endforeach
            </ul>
            @env('local')
                <x-card class="mt-4 border-dashed"><p class="tag">[PLACEHOLDER: brands, warranty, on-site or workshop, service area, response time]</p></x-card>
            @endenv
            <div data-hide-mobile-cta class="mt-6 grid md:flex">
                <x-button :href="$consultation('auto_id_service')">{{ __('auto_id.service.cta') }}</x-button>
            </div>
        </div>
    </section>

    <section class="panel-dark border-t border-line py-13 md:py-18 lg:py-22">
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header :title="__('auto_id.final.title')" :lead="__('auto_id.final.lead')" />
            <div data-hide-mobile-cta class="grid gap-2.5 md:flex md:flex-wrap">
                <x-button :href="$consultation('auto_id_final')">{{ __('ui.cta.consultation') }}</x-button>
                <x-button :href="route('solutions.index')" variant="ghost">{{ __('home.hero.secondary') }}</x-button>
            </div>
        </div>
    </section>
</x-layouts.app>
