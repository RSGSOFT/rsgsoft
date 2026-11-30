@props(['vendor', 'variant' => 'wide'])

{{--
    Vendor card (catalog spec §6.2). $vendor is the ProductPage vendor array (wide) or a VendorCard::compact() item (compact).
    The h3 link is stretched over the card (one tab stop); the website link of the wide variant sits above it with z-10.
    Compact (vendor list) renders its own <li>, shows the product count and never reads description or websiteUrl.
--}}
@php
    $compact = $variant === 'compact';
    $meta = array_values(array_filter([$vendor['country'], $vendor['market']]));
    $stretched = 'no-underline after:absolute after:inset-0 after:rounded-xl focus-visible:outline-0 focus-visible:after:outline-2 focus-visible:after:outline-offset-[3px] focus-visible:after:outline-red';
@endphp
@if ($compact)
    <li class="flex">
        <x-card tag="article" class="group relative h-full w-full gap-3 p-4 hover:border-red motion-safe:transition-colors motion-safe:duration-150">
            @if ($vendor['logoUrl'])
                {{-- alt follows spec §6.2; catalog.js hides the image if it fails to load (data-logo-img) --}}
                <img src="{{ $vendor['logoUrl'] }}" alt="{{ $vendor['name'] }}" width="120" height="48" loading="lazy" decoding="async" data-logo-img
                     class="h-12 w-[120px] shrink-0 rounded-md bg-plate object-contain p-1.5">
            @endif

            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <h3 class="text-[1.25rem] [overflow-wrap:anywhere]">
                    <a href="{{ $vendor['url'] }}" class="{{ $stretched }}">{{ $vendor['name'] }}</a>
                </h3>
                <x-partner-badge :badge="$vendor['badge']" />
            </div>

            @if ($meta)
                <p class="font-mono text-[0.8rem] text-muted">{{ implode(' · ', $meta) }}</p>
            @endif

            <p class="mt-auto pt-1 font-mono text-[0.88rem]">{{ $vendor['productCountLabel'] }}</p>
        </x-card>
    </li>
@else
    <x-card tag="article" class="group relative gap-4 hover:border-red motion-safe:transition-colors motion-safe:duration-150 md:flex-row md:items-start md:gap-6 md:p-6">
        @if ($vendor['logoUrl'])
            <img src="{{ $vendor['logoUrl'] }}" alt="" width="120" height="48" loading="lazy" decoding="async" data-logo-img
                 class="h-12 w-[120px] shrink-0 rounded-md bg-plate object-contain p-1.5">
        @endif

        <div class="flex min-w-0 flex-1 flex-col gap-2">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <h3 class="text-[1.25rem] [overflow-wrap:anywhere]">
                    <a href="{{ $vendor['url'] }}" class="{{ $stretched }}">{{ $vendor['name'] }}</a>
                </h3>
                <x-partner-badge :badge="$vendor['badge']" />
            </div>

            @if ($meta)
                <p class="font-mono text-[0.8rem] text-muted">{{ implode(' · ', $meta) }}</p>
            @endif

            @if ($vendor['description'])
                <p class="line-clamp-2 max-w-[68ch] text-muted">{{ $vendor['description'] }}</p>
            @endif

            <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1">
                <span aria-hidden="true" class="inline-flex min-h-12 items-center justify-center rounded-[10px] border border-line bg-surface px-4 font-semibold text-ink group-hover:border-ink motion-safe:transition motion-safe:duration-150">{{ __('catalog.product.vendor_more') }}</span>
                @if ($vendor['websiteUrl'])
                    <a href="{{ $vendor['websiteUrl'] }}" target="_blank" rel="noopener"
                       class="relative z-10 inline-flex min-h-12 items-center gap-1.5 text-ink underline underline-offset-[3px] hover:text-red-text">
                        {{ __('catalog.product.vendor_website') }}
                        <x-icon name="external" />
                        <span class="sr-only">{{ __('catalog.a11y.new_tab') }}</span>
                    </a>
                @endif
            </div>
        </div>
    </x-card>
@endif
