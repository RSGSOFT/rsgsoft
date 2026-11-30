@props(['name', 'class' => 'size-4'])

@php
    $paths = [
        'external' => '<path d="M7 17 17 7M8 7h9v9"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'sliders' => '<path d="M4 6h10M20 6h0M4 12h2M12 12h8M4 18h10M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="8" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
        'check' => '<path d="m5 12 5 5L20 7"/>',
        'close' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
        'prev' => '<path d="m15 6-6 6 6 6"/>',
        'next' => '<path d="m9 6 6 6-6 6"/>',
    ];
@endphp

<svg {{ $attributes->class([$class, 'shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $paths[$name] !!}</svg>
