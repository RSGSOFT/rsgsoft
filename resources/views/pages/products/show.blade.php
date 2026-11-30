{{-- Product page (catalog spec §5). $page is App\Services\ProductPage: public data only, never the model. --}}
@php
    $ctas = $page->ctas;
@endphp
<x-layouts.app :title="$page->seo['title']" :description="$page->seo['description']" :canonical="$page->seo['canonical']" :image="$page->seo['image']" :headerCta="$ctas->header">
    <x-slot:mobileCta>
        <div @class(['grid gap-2', 'grid-cols-[1fr_auto]' => $ctas->stickySecondary])>
            <x-cta-link :link="$ctas->stickyPrimary" full compact />
            @if ($ctas->stickySecondary)
                <x-cta-link :link="$ctas->stickySecondary" variant="ghost" compact />
            @endif
        </div>
    </x-slot:mobileCta>

    <x-product.hero :page="$page" />

    @if ($page->jumpNav)
        <x-product.jump-nav :items="$page->jumpNav" />
    @endif

    @foreach ($page->sections as $section)
        <section id="{{ $section['anchor'] }}" aria-labelledby="{{ $section['anchor'] }}-title" data-band="{{ $section['band'] }}"
                 @class([
                     'scroll-mt-4 py-13 md:py-18',
                     'band-surface bg-surface' => $section['band'] === 'surface',
                     'border-t border-line' => ! $loop->first || $page->jumpNav === [],
                 ])>
            <div class="mx-auto max-w-[1160px] px-4">
                <x-section-header :id="$section['anchor'].'-title'" :eyebrow="$section['key'] === 'plans' ? __('catalog.product.plans_eyebrow') : null" :title="$section['title']" />

                @switch ($section['key'])
                    @case ('overview')
                        <div class="rich" @if ($page->descriptionLocale) lang="{{ $page->descriptionLocale }}" @endif>{{ $page->description }}</div>
                        @break

                    @case ('plans')
                        <x-product.plans :plans="$page->plans" />
                        @break

                    @case ('features')
                        <x-product.features :groups="$page->featureGroups" />
                        @break

                    @case ('fit')
                        <x-product.fit :page="$page" />
                        @break

                    @case ('implementation')
                        <x-step-list :steps="array_values(__('catalog.product.steps'))" :label="__('catalog.product.steps_label')" />
                        @break

                    @case ('materials')
                        <x-product.materials :page="$page" />
                        @break

                    @case ('vendor')
                        <x-vendor-card :vendor="$page->vendor" />
                        @break
                @endswitch
            </div>
        </section>
    @endforeach

    <section data-hide-mobile-cta aria-labelledby="final-title" class="panel-dark border-t border-line py-13 md:py-18">
        <div class="relative mx-auto flex max-w-[1160px] flex-col gap-5 px-4">
            <h2 id="final-title" class="max-w-[24ch]">{{ $ctas->finalTitle }}</h2>
            <div class="flex flex-col gap-2.5 md:flex-row md:flex-wrap">
                <x-cta-link :link="$ctas->finalPrimary" full class="md:w-auto" />
                @if ($ctas->finalSecondary)
                    <x-cta-link :link="$ctas->finalSecondary" variant="ghost" full class="md:w-auto" />
                @endif
            </div>
        </div>
    </section>

    <x-compare-tray product />
</x-layouts.app>
