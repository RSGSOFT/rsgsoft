@props(['status'])

@php
    $status = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $styles = [
        'idea' => 'border border-line text-muted',
        'in_development' => 'border border-transparent bg-red-soft text-red-text',
        'pilot' => 'border border-transparent bg-red-fill text-red-ink',
        'live' => 'border border-transparent bg-ok-soft text-ok-text',
        // Product status (catalog). bg-surface keeps it legible over images.
        'coming_soon' => 'border border-line bg-surface text-muted',
    ];
    $label = $status === 'coming_soon' ? __('enums.product_status.coming_soon') : __('ui.status.'.$status);
@endphp

@if (isset($styles[$status]))
    <span {{ $attributes->class(['inline-flex items-center rounded-full px-2.5 py-0.5 font-mono text-[0.7rem] font-medium uppercase tracking-[0.08em]', $styles[$status]]) }}>{{ $label }}</span>
@endif
