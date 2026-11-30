{{-- Catalog pagination (spec §4.8). Below 700px: previous, "2 / 5", next. From 700px: numbers with ellipses. --}}
@if ($paginator->hasPages())
    @php
        $box = 'inline-flex size-12 items-center justify-center rounded-[10px] border font-mono text-[0.88rem] no-underline';
    @endphp
    <nav aria-label="{{ __('catalog.pagination.nav') }}" class="mt-8 flex justify-center">
        <ul class="flex flex-wrap items-center justify-center gap-2">
            <li>
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" class="{{ $box }} border-line text-muted"><x-icon name="prev" /><span class="sr-only">{{ __('catalog.pagination.prev') }}</span></span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $box }} border-line bg-surface hover:border-ink"><x-icon name="prev" /><span class="sr-only">{{ __('catalog.pagination.prev') }}</span></a>
                @endif
            </li>

            <li aria-current="page" class="px-2 font-mono text-[0.88rem] md:hidden">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="hidden size-12 items-center justify-center font-mono text-muted md:inline-flex" aria-hidden="true">{{ $element }}</li>
                @elseif (is_array($element))
                    @foreach ($element as $page => $url)
                        <li class="hidden md:block">
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="{{ $box }} border-transparent bg-red-fill text-red-ink"><span class="sr-only">{{ __('catalog.pagination.page', ['page' => $page]) }}</span><span aria-hidden="true">{{ $page }}</span></span>
                            @else
                                <a href="{{ $url }}" aria-label="{{ __('catalog.pagination.page', ['page' => $page]) }}" class="{{ $box }} border-line bg-surface hover:border-ink">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $box }} border-line bg-surface hover:border-ink"><x-icon name="next" /><span class="sr-only">{{ __('catalog.pagination.next') }}</span></a>
                @else
                    <span aria-disabled="true" class="{{ $box }} border-line text-muted"><x-icon name="next" /><span class="sr-only">{{ __('catalog.pagination.next') }}</span></span>
                @endif
            </li>
        </ul>
    </nav>
@endif
