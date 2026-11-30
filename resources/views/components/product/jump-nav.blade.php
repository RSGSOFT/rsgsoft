@props(['items'])

{{-- On-page anchors (catalog spec §5.10). Not sticky: the header already is. Rendered by the caller only with 3 or more anchors. --}}
<nav aria-label="{{ __('catalog.product.on_page') }}" class="band-surface border-y border-line bg-surface">
    <ul class="mx-auto flex max-w-[1160px] gap-1 overflow-x-auto px-4">
        @foreach ($items as $item)
            <li class="shrink-0">
                <a href="#{{ $item['anchor'] }}" class="inline-flex min-h-12 items-center px-3 text-[0.88rem] whitespace-nowrap no-underline hover:text-red-text focus-visible:-outline-offset-2">{{ $item['title'] }}</a>
            </li>
        @endforeach
    </ul>
</nav>
