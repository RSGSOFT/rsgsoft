@props(['page'])

{{--
    Hero of the product page (catalog spec §5.2, §5.3): meta, h1, tagline, chips, price, CTAs, then the gallery.
    Phone order is text first, gallery after the CTAs. The one primary button of the hero is the red one.
--}}
@php
    $vendor = $page->vendor;
    $chip = 'rounded-full border border-line px-2 font-mono text-[0.7rem] leading-normal tracking-[0.04em] text-muted';
    $chips = array_values(array_filter([...$page->deployment, ...$page->platforms, ...$page->businessSizes, $page->languages ? implode(' ', $page->languages) : null]));
    $hasGallery = $page->gallery !== [];
@endphp
<section class="band-surface bg-surface">
    <div class="mx-auto max-w-[1160px] px-4 pb-10 md:pb-14">
        <x-breadcrumbs :items="$page->breadcrumbs" class="pt-1" />

        <div @class(['mt-2 grid gap-6', 'lg:grid-cols-[0.9fr_1.1fr] lg:items-start lg:gap-8' => $hasGallery])>
            <div @class(['flex min-w-0 flex-col gap-4', 'max-w-[760px]' => ! $hasGallery])>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-0">
                    <a href="{{ $vendor['url'] }}" class="inline-flex min-h-12 items-center no-underline hover:text-red-text">
                        @if ($vendor['logoUrl'])
                            <img src="{{ $vendor['logoUrl'] }}" alt="{{ $vendor['name'] }}" width="120" height="32" decoding="async" class="h-8 w-auto max-w-[120px] rounded-md bg-plate px-1.5 object-contain">
                        @else
                            <span class="tag [overflow-wrap:anywhere]">{{ $vendor['name'] }}</span>
                        @endif
                    </a>
                    @if ($page->categoryUrl)
                        <a href="{{ $page->categoryUrl }}" class="tag inline-flex min-h-12 items-center no-underline hover:text-red-text [overflow-wrap:anywhere]">{{ $page->categoryName }}</a>
                    @endif
                    @if ($page->comingSoon)
                        <x-status-pill status="coming_soon" />
                    @endif
                </div>

                <h1 class="text-[2.15rem] [overflow-wrap:anywhere] md:text-[2.5rem] lg:text-[3rem]">{{ $page->name }}</h1>

                @if ($page->tagline)
                    <p @if ($page->taglineLocale) lang="{{ $page->taglineLocale }}" @endif class="max-w-[62ch] text-[1.08rem] text-muted">{{ $page->tagline }}</p>
                @endif

                @if ($chips)
                    <ul class="flex flex-wrap gap-1.5">
                        @foreach ($chips as $label)
                            <li class="{{ $chip }}">{{ $label }}</li>
                        @endforeach
                    </ul>
                @endif

                @if ($page->priceText)
                    <div class="flex flex-col gap-1">
                        <p class="tag">{{ __('catalog.product.price') }}</p>
                        <x-price-line :card="$page" large />
                    </div>
                @endif

                <div data-hide-mobile-cta class="flex flex-col gap-2.5 pt-1 md:flex-row md:flex-wrap">
                    <x-cta-link :link="$page->ctas->heroPrimary" full class="md:w-auto" />
                    @if ($page->ctas->heroSecondary)
                        <x-cta-link :link="$page->ctas->heroSecondary" variant="ghost" full class="md:w-auto" />
                    @endif
                </div>
                @if ($page->ctas->heroNote)
                    <p class="text-[0.88rem] text-muted">{{ $page->ctas->heroNote }}</p>
                @endif

                <div class="flex flex-wrap items-center gap-x-4">
                    <x-compare-toggle :slug="$page->slug" :name="$page->name" />
                    <a href="{{ route('compare', [], false) }}" hidden data-compare-ui data-compare-link data-text="{{ __('catalog.compare.link', ['count' => ':count']) }}"
                       class="inline-flex min-h-12 items-center text-[0.88rem] text-ink underline underline-offset-[3px] hover:text-red-text"></a>
                </div>
                <p role="status" data-compare-status data-message="{{ __('catalog.compare.limit') }}" class="text-[0.88rem] text-muted empty:hidden"></p>
            </div>

            @if ($hasGallery)
                <x-gallery :images="$page->gallery" />
            @endif
        </div>
    </div>
</section>
