@props(['status'])

@php
    $status = $status instanceof \App\Enums\ProductStatus ? $status : \App\Enums\ProductStatus::tryFrom((string) $status);
    $styles = [
        'draft' => 'border border-line text-muted',
        'active' => 'border border-transparent bg-ok-soft text-ok-text',
        'coming_soon' => 'border border-transparent bg-red-soft text-red-text',
        'archived' => 'border border-dashed border-line text-muted',
    ];
@endphp

@if ($status)
    <span {{ $attributes->class(['inline-flex items-center rounded-full px-2.5 py-0.5 font-mono text-[0.7rem] font-medium uppercase tracking-[0.08em]', $styles[$status->value]]) }}
          data-product-status="{{ $status->value }}">{{ $status->label() }}</span>
@endif
