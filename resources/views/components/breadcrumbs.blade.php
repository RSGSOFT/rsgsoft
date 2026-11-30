@props(['items'])

{{-- $items: list of ['label' => string, 'url' => ?string]. The last item is the current page (text, not a link). --}}
<nav aria-label="{{ __('catalog.breadcrumbs.label') }}" {{ $attributes }}>
    <ol class="flex flex-wrap items-center">
        @foreach ($items as $item)
            <li class="flex items-center">
                @if ($loop->last || empty($item['url']))
                    <span @if ($loop->last) aria-current="page" @endif class="inline-flex min-h-12 items-center font-mono text-[0.78rem] text-muted">{{ $item['label'] }}</span>
                @else
                    <a href="{{ $item['url'] }}" class="inline-flex min-h-12 items-center font-mono text-[0.78rem] text-muted no-underline hover:text-red-text">{{ $item['label'] }}</a>
                    <span class="px-2 font-mono text-[0.78rem] text-muted" aria-hidden="true">/</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
