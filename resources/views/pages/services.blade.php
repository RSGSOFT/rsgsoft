@php
    use App\Enums\LeadType;
    use App\Support\LeadLink;

    $consultation = fn (string $source): string => LeadLink::to(LeadType::Consultation, $source);
    $crumbs = [['label' => __('ui.nav.home'), 'url' => route('home')], ['label' => __('ui.nav.services'), 'url' => null]];
    $bands = 'scroll-mt-20 border-t border-line py-13 md:py-18 lg:py-22';
@endphp
<x-layouts.app :title="__('services.meta.title')" :description="__('services.meta.description')"
               :headerCta="['label' => __('ui.cta.consultation'), 'href' => $consultation('services_header'), 'variant' => 'ghost']">
    <x-slot:mobileCta>
        <x-button :href="$consultation('services_sticky')" full>{{ __('ui.cta.consultation') }}</x-button>
    </x-slot:mobileCta>

    <x-page-hero :crumbs="$crumbs" :eyebrow="__('services.hero.eyebrow')" :title="__('services.hero.title')" :accent="__('services.hero.accent')" :lead="__('services.hero.lead')">
        <x-button :href="$consultation('services_hero')">{{ __('ui.cta.consultation') }}</x-button>
        <x-button href="#implementation" variant="ghost">{{ __('services.hero.secondary') }}</x-button>
    </x-page-hero>

    <section id="development" class="{{ $bands }}">
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header marker :eyebrow="__('services.development.eyebrow')" :title="__('services.development.title')" :lead="__('services.development.lead')" />
            <ul class="grid grid-cols-2 gap-3 md:gap-4 lg:grid-cols-4">
                @foreach (['web', 'dashboards', 'ecommerce', 'pda'] as $item)
                    <x-card tag="li"><h3 class="break-words">{{ __('services.development.items.'.$item) }}</h3></x-card>
                @endforeach
            </ul>
        </div>
    </section>

    <section id="integrations" class="band-surface bg-surface {{ $bands }}">
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header marker :eyebrow="__('services.integrations.eyebrow')" :title="__('services.integrations.title')" :lead="__('services.integrations.lead')" />
            <ul class="grid grid-cols-2 gap-3 md:gap-4 lg:grid-cols-4">
                @foreach (['one_c', 'pos', 'fiscal', 'payment'] as $item)
                    <x-card tag="li"><h3 class="break-words">{{ __('services.integrations.items.'.$item) }}</h3></x-card>
                @endforeach
            </ul>
            @env('local')
                <x-card class="mt-4 border-dashed"><p class="tag">[PLACEHOLDER: confirmed fiscal and payment systems]</p></x-card>
            @endenv
            <div data-hide-mobile-cta class="mt-6 grid md:flex">
                <x-button :href="$consultation('services_integrations')" variant="ghost">{{ __('services.integrations.cta') }}</x-button>
            </div>
        </div>
    </section>

    <section id="implementation" class="{{ $bands }}">
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header marker :eyebrow="__('services.implementation.eyebrow')" :title="__('services.implementation.title')" :lead="__('services.implementation.lead')" />
            <x-step-list :steps="array_values(__('catalog.product.steps'))" :label="__('catalog.product.steps_label')" />
            @env('local')
                <x-card class="mt-4 border-dashed"><p class="tag">[PLACEHOLDER: typical duration per step]</p></x-card>
            @endenv
            <div data-hide-mobile-cta class="mt-6 grid md:flex">
                <x-button :href="$consultation('services_implementation')">{{ __('services.implementation.cta') }}</x-button>
            </div>
        </div>
    </section>

    <section id="support" class="band-surface bg-surface {{ $bands }}">
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header marker :eyebrow="__('services.support.eyebrow')" :title="__('services.support.title')" :lead="__('services.support.lead')" />
            @env('local')
                <x-card class="mb-4 border-dashed"><p class="tag">[PLACEHOLDER: support scope: channels, hours, response time, training, data migration]</p></x-card>
            @endenv
            <div data-hide-mobile-cta class="grid gap-2.5 md:flex md:flex-wrap">
                <x-button :href="LeadLink::to(LeadType::Contact, 'services_support')" variant="ghost">{{ __('services.support.cta') }}</x-button>
                <x-button :href="route('auto-id').'#service'" variant="ghost">{{ __('services.support.hardware_link') }}</x-button>
            </div>
        </div>
    </section>

    @env('local')
        <section class="{{ $bands }}">
            <div class="mx-auto max-w-[1160px] px-4">
                <x-card class="border-dashed"><p class="tag">[PLACEHOLDER: cases, service prices]</p></x-card>
            </div>
        </section>
    @endenv

    <section class="panel-dark border-t border-line py-13 md:py-18 lg:py-22">
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header :title="__('services.final.title')" :lead="__('services.final.lead')" />
            <div data-hide-mobile-cta class="grid gap-2.5 md:flex md:flex-wrap">
                <x-button :href="$consultation('services_final')">{{ __('ui.cta.consultation') }}</x-button>
                <x-button :href="route('solutions.index')" variant="ghost">{{ __('home.hero.secondary') }}</x-button>
            </div>
        </div>
    </section>
</x-layouts.app>
