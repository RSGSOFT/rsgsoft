@props(['value' => null, 'top' => false])

{{-- Mark plus word, always (catalog spec §7.3). Unknown (null) is a dash with sr-only text and no icon: it must never read as "no".
     `top` aligns the mark with the first line when the word wraps (compare table on phones). --}}
@php
    $value = $value instanceof \App\Enums\FeatureValue ? $value : null;
    $paths = [
        'yes' => '<path d="m5 12 5 5L20 7"/>',
        'partial' => '<circle cx="12" cy="12" r="8"/><path d="M12 4a8 8 0 0 1 0 16z" fill="currentColor"/>',
        'addon' => '<path d="M12 5v14M5 12h14"/>',
        'no' => '<path d="M6 6l12 12M18 6 6 18"/>',
    ];
    $tone = match ($value) {
        \App\Enums\FeatureValue::Yes => 'text-ok-text',
        \App\Enums\FeatureValue::No => 'text-muted',
        default => 'text-ink',
    };
@endphp

@if ($value)
    <span {{ $attributes->class(['inline-flex '.($top ? 'items-start' : 'items-center').' gap-1.5 font-medium', $tone]) }}>
        <svg @class(['size-4 shrink-0', 'mt-[0.15em]' => $top]) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $paths[$value->value] !!}</svg>
        {{ $value->label() }}
    </span>
@else
    <span {{ $attributes->class('font-mono text-muted') }}><span aria-hidden="true">—</span><span class="sr-only">{{ __('catalog.feature.unknown') }}</span></span>
@endif
