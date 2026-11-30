@props(['highlight' => false, 'flush' => false, 'tag' => 'div'])

<{{ $tag }} {{ $attributes->class([
    'flex min-w-0 flex-col rounded-xl border bg-surface text-ink [.band-surface_&]:bg-bg',
    'gap-2 p-5' => ! $flush,
    'border-line' => ! $highlight,
    'border-red' => $highlight,
]) }}>
    {{ $slot }}
</{{ $tag }}>
