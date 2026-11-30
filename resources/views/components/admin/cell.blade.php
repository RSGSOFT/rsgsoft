@props(['label'])

{{-- A list cell: the label is visible on phone cards and kept for screen readers on desktop rows. --}}
<div {{ $attributes->class(['flex min-w-0 flex-col gap-0.5 break-words']) }}>
    <span class="tag lg:sr-only">{{ $label }}</span>
    <div class="min-w-0">{{ $slot }}</div>
</div>
