{{-- Vendor page (catalog spec §6.4). $page is App\Services\VendorPage: public data only. --}}
@php
    $meta = array_values(array_filter([$page->country, $page->market]));
    $headerCta = ['label' => __('ui.cta.consultation'), 'href' => $page->leadUrl, 'variant' => 'ghost'];
@endphp
<x-layouts.app :title="$page->seo['title']" :description="$page->seo['description']" :robots="$page->seo['robots']" :canonical="$page->seo['canonical']" :headerCta="$headerCta">
    <x-slot:mobileCta>
        {{-- The hero button is the red primary; with no products the bar stays ghost so the view keeps one. --}}
        <x-button :href="$page->leadUrl" :variant="$page->isEmpty ? 'ghost' : 'primary'" full compact>{{ __('ui.cta.consultation') }}</x-button>
    </x-slot:mobileCta>

    <section class="band-surface bg-surface">
        <div class="mx-auto max-w-[1160px] px-4 pb-10 md:pb-14">
            <x-breadcrumbs :items="$page->breadcrumbs" class="pt-1" />

            <div class="mt-2 flex flex-col gap-4 md:flex-row md:items-start md:gap-6">
                @if ($page->logoUrl)
                    <img src="{{ $page->logoUrl }}" alt="" width="120" height="48" decoding="async" data-logo-img
                         class="h-12 w-[120px] shrink-0 rounded-md bg-plate object-contain p-1.5">
                @endif

                <div class="flex min-w-0 flex-1 flex-col gap-4">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                        <h1 class="text-[2.15rem] [overflow-wrap:anywhere] md:text-[2.5rem] lg:text-[3rem]">{{ $page->name }}</h1>
                        <x-partner-badge :badge="$page->badge" />
                    </div>

                    @if ($page->sentence)
                        <p class="max-w-[62ch] text-[1.08rem] text-muted">{{ $page->sentence }}</p>
                    @endif

                    @if ($meta)
                        <p class="font-mono text-[0.88rem] text-muted">{{ implode(' · ', $meta) }}</p>
                    @endif

                    @if ($page->description)
                        <div class="rich max-w-[68ch]" @if ($page->descriptionLocale) lang="{{ $page->descriptionLocale }}" @endif>{{ $page->description }}</div>
                    @endif

                    @if ($page->websiteUrl)
                        <a href="{{ $page->websiteUrl }}" target="_blank" rel="noopener"
                           class="inline-flex min-h-12 items-center gap-1.5 self-start text-ink underline underline-offset-[3px] hover:text-red-text">
                            {{ __('catalog.product.vendor_website') }}
                            <x-icon name="external" />
                            <span class="sr-only">{{ __('catalog.a11y.new_tab') }}</span>
                        </a>
                    @endif

                    <div data-hide-mobile-cta class="flex flex-col gap-2.5 pt-1 md:flex-row md:flex-wrap">
                        <x-button :href="$page->leadUrl" full class="md:w-auto">{{ __('ui.cta.consultation') }}</x-button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="results" tabindex="-1" @unless ($page->isEmpty) aria-labelledby="products-title" @endunless class="scroll-mt-20 border-t border-line py-13 outline-none md:py-18">
        <div class="mx-auto max-w-[1160px] px-4">
            @if ($page->isEmpty)
                <x-empty-state :title="__('catalog.vendor.none')">
                    <x-button :href="$page->leadUrl" variant="ghost">{{ __('ui.cta.consultation') }}</x-button>
                </x-empty-state>
            @else
                <h2 id="products-title" class="[overflow-wrap:anywhere]">{{ $page->productsTitle }}</h2>
                <p class="mb-5 mt-2 font-mono text-[0.88rem]">{{ $page->productsCount }}</p>

                <ul class="grid items-stretch gap-3 md:grid-cols-2 md:gap-4 lg:grid-cols-3">
                    @foreach ($page->products as $product)
                        <x-product-card :product="$product" :index="$loop->index" sizes="(min-width:1000px) 365px, (min-width:700px) 326px, calc(100vw - 32px)" />
                    @endforeach
                </ul>

                {{ $page->products->links('vendor.pagination.rsg') }}
            @endif

            <p class="mt-8">
                <a href="{{ $page->solutionsUrl }}" class="inline-flex min-h-12 items-center gap-1.5 font-semibold hover:text-red-text">{{ __('catalog.list.title') }}<span aria-hidden="true">&rarr;</span></a>
            </p>
        </div>
    </section>

    <x-compare-tray />
</x-layouts.app>
