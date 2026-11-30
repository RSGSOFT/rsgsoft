@props(['cols'])

<li {{ $attributes->class(['grid min-w-0 gap-3 rounded-xl border border-line bg-surface p-4 lg:items-center lg:gap-4 lg:rounded-none lg:border-0 lg:px-5 lg:py-3', $cols]) }}>
    {{ $slot }}
</li>
