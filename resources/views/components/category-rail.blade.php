@props(['label', 'items', 'all' => null])

{{-- Category links in one scrolling row. $all: ['url', 'current'] adds the "All" chip first. --}}
@php
    $chip = 'inline-flex min-h-12 items-center rounded-full border px-3.5 font-mono text-[0.8rem] whitespace-nowrap no-underline motion-safe:transition-colors motion-safe:duration-150';
    $idle = 'border-line bg-surface hover:border-ink';
    $current = 'border-transparent bg-red-fill text-red-ink';
@endphp

<nav aria-label="{{ $label }}" {{ $attributes }}>
    <ul data-rail class="relative -mx-4 flex gap-2 overflow-x-auto px-4 lg:mx-0 lg:flex-wrap lg:overflow-visible lg:px-0">
        @if ($all)
            <li class="shrink-0">
                <a href="{{ $all['url'] }}" @if ($all['current']) aria-current="page" @endif class="{{ $chip }} {{ $all['current'] ? $current : $idle }}">{{ __('catalog.list.all') }}</a>
            </li>
        @endif
        @foreach ($items as $item)
            <li class="shrink-0">
                <a href="{{ $item['url'] }}" @if ($item['current']) aria-current="page" @endif class="{{ $chip }} {{ $item['current'] ? $current : $idle }}">{{ $item['name'] }}</a>
            </li>
        @endforeach
    </ul>
</nav>
