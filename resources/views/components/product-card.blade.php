@props([
    'product',
    'index' => null,
    'compare' => true,
    'sizes' => '(min-width:1160px) 277px, (min-width:1000px) 344px, (min-width:700px) 326px, calc(100vw - 32px)',
])

{{--
    The single software card (catalog spec §3). Expects a product loaded with Product::forCard() (vendor, category, mainImage).
    One tab stop: the h3 link is stretched over the card; "Details" is visual only. Real controls sit above it with z-10.
    No red button here: a grid shows many cards at once. The compare toggle (spec §7.6) sits in the actions row; home passes :compare="false".
    JS marks the card with data-in-compare (tick, red edge) when its product is in the compare list.
--}}
@php
    $card = \App\Services\ProductCard::for($product);
    $vendor = $product->vendor;
    $words = preg_split('/[^\p{L}\p{N}]+/u', trim($product->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $monogram = mb_strtoupper(count($words) > 1
        ? mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1)
        : mb_substr($words[0] ?? '', 0, 2));
    $deployment = $product->deployment?->map(fn ($item) => $item->label())->all() ?? [];
    $platforms = $product->platforms?->map(fn ($item) => $item->label())->all() ?? [];
    $languages = array_map('strtolower', array_filter((array) $product->ui_languages, 'is_string'));
    $shownLanguages = array_values(array_intersect($languages, ['uz', 'ru', 'en']));
    $otherLanguages = count($languages) - count($shownLanguages);
    $eager = $index !== null && $index < 3;
    $chip = 'rounded-full border border-line px-2 font-mono text-[0.7rem] leading-normal tracking-[0.04em] text-muted';
@endphp

<li class="flex">
    <x-card flush tag="article" class="product-card group relative h-full w-full hover:border-red data-[in-compare]:border-red data-[in-compare]:shadow-[0_0_0_1px_var(--rsg-red)] motion-safe:transition-colors motion-safe:duration-150">
        <div class="card-stage relative aspect-video overflow-hidden rounded-t-[11px] border-b border-line bg-bg [.band-surface_&]:bg-surface" @if ($card->imageUrl) data-has-image @endif>
            @if ($card->imageUrl)
                <img src="{{ $card->imageUrl }}"
                     @if ($card->imageSrcset) srcset="{{ $card->imageSrcset }}" sizes="{{ $sizes }}" @endif
                     width="480" height="270" alt=""
                     @unless ($eager) loading="lazy" @endunless
                     @if ($index === 0) fetchpriority="high" @endif
                     decoding="async"
                     class="absolute inset-0 size-full object-contain">
            @endif
            <div class="card-fallback absolute inset-0 grid place-items-center" aria-hidden="true">
                @if ($card->vendorLogoUrl)
                    <img src="{{ $card->vendorLogoUrl }}" alt="" width="140" height="40" loading="lazy" class="max-h-10 w-auto max-w-[140px] rounded-md bg-plate px-2 py-1 object-contain">
                @else
                    <span class="rounded-md bg-bg px-2.5 py-0.5 font-mono text-[1.6rem] font-medium text-muted">{{ $monogram }}</span>
                @endif
            </div>
            @if ($card->comingSoon)
                <x-status-pill status="coming_soon" class="absolute left-2 top-2" />
            @endif
        </div>

        <div class="flex min-w-0 flex-1 flex-col gap-2 p-4">
            <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                @if ($card->vendorLogoUrl)
                    <img src="{{ $card->vendorLogoUrl }}" alt="{{ $vendor->name }}" width="120" height="32" loading="lazy" class="h-8 w-auto max-w-[120px] rounded-md bg-plate px-1.5 object-contain">
                @else
                    <span class="tag [overflow-wrap:anywhere]">{{ $vendor->name }}</span>
                @endif
                <span class="tag [overflow-wrap:anywhere]">{{ $product->category->name }}</span>
            </div>

            <h3 class="[overflow-wrap:anywhere]">
                <a href="{{ route('products.show', ['slug' => $product->slug]) }}"
                   class="no-underline after:absolute after:inset-0 after:rounded-xl focus-visible:outline-0 focus-visible:after:outline-2 focus-visible:after:outline-offset-[3px] focus-visible:after:outline-red">{{ $product->name }}</a>
            </h3>

            @if ($card->tagline)
                <p @if ($card->taglineLocale) lang="{{ $card->taglineLocale }}" @endif class="line-clamp-3 text-[0.92rem] leading-[1.45] text-muted">{{ $card->tagline }}</p>
            @endif

            @if ($deployment || $platforms || $shownLanguages || $otherLanguages > 0)
                <ul class="flex flex-wrap gap-1">
                    @foreach ($deployment as $label)
                        <li class="{{ $chip }}">{{ $label }}</li>
                    @endforeach
                    @foreach (array_slice($platforms, 0, 3) as $label)
                        <li class="{{ $chip }}">{{ $label }}</li>
                    @endforeach
                    @if (count($platforms) > 3)
                        <li class="{{ $chip }}"><span aria-hidden="true">+{{ count($platforms) - 3 }}</span><span class="sr-only">{{ __('catalog.card.more', ['count' => count($platforms) - 3]) }}</span></li>
                    @endif
                    @if ($shownLanguages || $otherLanguages > 0)
                        <li class="{{ $chip }}">{{ strtoupper(implode(' ', $shownLanguages)) }}@if ($otherLanguages > 0) <span aria-hidden="true">+{{ $otherLanguages }}</span><span class="sr-only">{{ __('catalog.card.more', ['count' => $otherLanguages]) }}</span>@endif</li>
                    @endif
                </ul>
            @endif

            <div class="mt-auto flex flex-col gap-2 border-t border-line pt-2">
                <x-price-line :card="$card" />
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    @if ($card->tryUrl)
                        <a href="{{ $card->tryUrl }}" rel="sponsored nofollow noopener" target="_blank"
                           class="relative z-10 inline-flex min-h-12 w-full flex-1 items-center justify-center gap-2 rounded-[10px] border border-line bg-surface px-4 font-semibold text-ink no-underline hover:border-ink motion-safe:transition motion-safe:duration-150">
                            {{ __('catalog.card.try') }}
                            <x-icon name="external" />
                            <span class="sr-only">{{ __('catalog.a11y.new_tab') }}</span>
                        </a>
                    @endif
                    <span aria-hidden="true" class="inline-flex min-h-12 flex-1 items-center justify-center rounded-[10px] border border-line bg-surface px-4 font-semibold text-ink group-hover:border-ink motion-safe:transition motion-safe:duration-150">{{ __('catalog.card.details') }}</span>
                    @if ($compare)
                        <x-compare-toggle :slug="$product->slug" :name="$product->name" class="flex-none" />
                    @endif
                </div>
            </div>
        </div>
    </x-card>
</li>
