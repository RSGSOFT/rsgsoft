@props(['page'])

{{-- Brochure and video as ghost link cards (catalog spec §5.9). The video is a link, never an embed. --}}
@php
    $card = 'flex min-h-12 items-center gap-3 rounded-xl border border-line bg-surface p-4 font-semibold text-ink no-underline hover:border-ink motion-safe:transition motion-safe:duration-150 [.band-surface_&]:bg-bg';
@endphp
<ul class="grid gap-3 md:grid-cols-2 md:gap-4">
    @if ($page->brochure)
        <li>
            <a href="{{ $page->brochure['url'] }}" download class="{{ $card }}">
                <svg class="size-6 shrink-0 text-red" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14"/></svg>
                <span class="min-w-0 flex-1">{{ __('catalog.product.brochure') }}</span>
                <span class="shrink-0 font-mono text-[0.8rem] font-normal text-muted">{{ $page->brochure['type'] }} · {{ $page->brochure['size'] }}</span>
            </a>
        </li>
    @endif
    @if ($page->videoUrl)
        <li>
            <a href="{{ $page->videoUrl }}" target="_blank" rel="noopener" class="{{ $card }}">
                <svg class="size-6 shrink-0 text-red" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="m10 8.5 5 3.5-5 3.5z"/></svg>
                <span class="min-w-0 flex-1">{{ __('catalog.product.video') }}</span>
                <x-icon name="external" />
                <span class="sr-only">{{ __('catalog.a11y.new_tab') }}</span>
            </a>
        </li>
    @endif
</ul>
