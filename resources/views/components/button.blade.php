@props([
    'href' => null,
    'variant' => 'primary',
    'full' => false,
    'compact' => false,
    'disabled' => false,
    'type' => 'button',
])

@php
    $classes = [
        'inline-flex min-h-12 items-center justify-center gap-2 rounded-[10px] border font-semibold no-underline',
        'px-5' => ! $compact,
        'px-3' => $compact,
        'motion-safe:transition motion-safe:duration-150',
        'w-full' => $full,
        'border-transparent bg-red-fill text-red-ink hover:bg-red-fill-hover' => $variant === 'primary',
        'border-line bg-surface text-ink hover:border-ink' => $variant === 'ghost',
        'pointer-events-none cursor-not-allowed opacity-60' => $disabled,
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }} @if ($disabled) aria-disabled="true" tabindex="-1" @endif>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }} @disabled($disabled)>{{ $slot }}</button>
@endif
