{{-- Solutions list and category pages (catalog spec §4). Data comes from SolutionSearch::listing(). --}}
@php
    $panelVisible = $filterPanel['visible'];
    $isEmpty = $emptyState !== null;
    $title = $category?->name ?? __('catalog.list.title');
    $intro = $category ? trim((string) $category->description) : '';
    $metaDescription = $category && $intro !== ''
        ? \Illuminate\Support\Str::limit(strip_tags($intro), 160)
        : __('catalog.list.lead');

    $crumbs = [
        ['label' => __('ui.nav.home'), 'url' => route('home')],
        ['label' => __('ui.nav.solutions'), 'url' => $category ? route('solutions.index') : null],
    ];
    if ($category?->parent) {
        $crumbs[] = ['label' => $category->parent->name, 'url' => route('solutions.category', ['category' => $category->parent->slug])];
    }
    if ($category) {
        $crumbs[] = ['label' => $category->name, 'url' => null];
    }

    $cardSizes = $panelVisible
        ? '(min-width:1160px) 277px, (min-width:1000px) 344px, (min-width:700px) 326px, calc(100vw - 32px)'
        : '(min-width:1000px) 365px, (min-width:700px) 326px, calc(100vw - 32px)';
@endphp
<x-layouts.app :title="$title" :description="$metaDescription" :robots="$robots" :canonical="$canonical">
    <div class="mx-auto max-w-[1160px] px-4">
        <x-breadcrumbs :items="$crumbs" class="pt-1" />

        <header class="flex flex-col gap-3 pb-4 pt-2 md:pb-6">
            <p class="eyebrow"><span aria-hidden="true">//</span> {{ $category ? __('ui.nav.solutions') : __('catalog.list.eyebrow') }}</p>
            <h1 class="text-[2.15rem] md:text-[2.5rem] lg:text-[3rem]">{{ $title }}</h1>
            @if ($category)
                @if ($intro !== '')
                    <p class="max-w-[62ch] whitespace-pre-line text-muted">{{ $intro }}</p>
                @endif
            @else
                <p class="max-w-[62ch] text-[1.02rem] text-muted">{{ __('catalog.list.lead') }}</p>
            @endif
        </header>

        @if ($categoryRail)
            <x-category-rail :label="__('catalog.rail.label')" :all="$categoryRail['all']" :items="$categoryRail['items']" />
        @endif
        @if ($childRail)
            <x-category-rail :label="__('catalog.rail.children')" :items="$childRail" class="mt-2" />
        @endif

        <div @class([
            'flex flex-col gap-6 pb-13 pt-6 md:pb-18',
            'lg:grid lg:grid-cols-[240px_minmax(0,1fr)]' => $panelVisible,
        ])>
            @if ($panelVisible)
                <aside id="filters" aria-labelledby="filters-title" class="order-last scroll-mt-20 rounded-xl border border-line bg-surface px-4 py-4 lg:order-none lg:self-start">
                    <h2 id="filters-title" class="mb-1 text-[1.15rem] font-semibold">{{ __('catalog.filter.title') }}</h2>
                    <x-filter-panel :panel="$filterPanel" :filters="$filters" :action="$baseUrl" />
                </aside>
            @endif

            <section id="results" tabindex="-1" class="min-w-0 scroll-mt-20 outline-none">
                <h2 class="sr-only">{{ __('catalog.results.heading') }}</h2>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                    <div class="flex items-center gap-3">
                        @if ($panelVisible)
                            <a href="#filters" data-filter-open aria-controls="filter-sheet"
                               class="inline-flex min-h-12 items-center gap-2 rounded-[10px] border border-line bg-surface px-4 font-semibold text-ink no-underline hover:border-ink motion-safe:transition motion-safe:duration-150 lg:hidden">
                                <x-icon name="sliders" />
                                {{ __('catalog.filter.title') }}@if ($filters->activeCount() > 0)<span aria-hidden="true"> · {{ $filters->activeCount() }}</span><span class="sr-only">, {{ $filters->activeCount() }}</span>@endif
                            </a>
                        @endif
                        <p class="font-mono text-[0.88rem]">{{ trans_choice('catalog.results.count', $products->total(), ['count' => $products->total()]) }}</p>
                    </div>

                    @unless ($isEmpty)
                        <nav aria-label="{{ __('catalog.sort.label') }}" class="flex w-full flex-wrap items-center gap-x-1 md:ml-auto md:w-auto">
                            <span class="tag mr-2 hidden md:inline" aria-hidden="true">{{ __('catalog.sort.label') }}</span>
                            @foreach ($sortLinks as $link)
                                <a href="{{ $link['url'] }}" @if ($link['current']) aria-current="true" @endif
                                   @class([
                                       'inline-flex min-h-12 items-center border-b-2 px-3 font-mono text-[0.8rem] no-underline',
                                       'border-red font-medium text-ink' => $link['current'],
                                       'border-transparent text-muted hover:text-ink' => ! $link['current'],
                                   ])>{{ $link['label'] }}</a>
                            @endforeach
                        </nav>
                    @endunless
                </div>

                @if ($activeFilters)
                    <x-active-filters :chips="$activeFilters" :reset-url="$baseUrl" class="mt-2" />
                @endif

                @if ($isEmpty)
                    <div class="mt-4">
                        @if ($emptyState === 'filters')
                            <x-empty-state :title="__('catalog.empty.filters_title')" :text="__('catalog.empty.filters_text')">
                                <x-button :href="$baseUrl" variant="ghost">{{ __('catalog.filter.reset') }}</x-button>
                                <x-button :href="\App\Support\LeadLink::to(\App\Enums\LeadType::Consultation, 'catalog_empty')">{{ __('catalog.cta.find') }}</x-button>
                            </x-empty-state>
                        @else
                            <x-empty-state :title="__('catalog.empty.category_title')" :text="__('catalog.empty.category_text')">
                                <x-button :href="\App\Support\LeadLink::to(\App\Enums\LeadType::Consultation, 'catalog_empty')">{{ __('catalog.cta.find') }}</x-button>
                                @if ($emptyState === 'category')
                                    <x-button :href="route('solutions.index')" variant="ghost">{{ __('catalog.empty.all_solutions') }}</x-button>
                                @endif
                            </x-empty-state>
                        @endif
                    </div>
                @else
                    <ul @class([
                        'mt-4 grid items-stretch gap-3 md:grid-cols-2 md:gap-4',
                        'min-[1160px]:grid-cols-3' => $panelVisible,
                        'lg:grid-cols-3' => ! $panelVisible,
                    ])>
                        @foreach ($products as $product)
                            <x-product-card :product="$product" :index="$loop->index" :sizes="$cardSizes" />
                        @endforeach
                    </ul>

                    {{ $products->links('vendor.pagination.rsg') }}
                @endif
            </section>
        </div>
    </div>

    @unless ($isEmpty)
        <section class="band-surface border-t border-line bg-surface py-13 md:py-18">
            <div class="mx-auto max-w-[1160px] px-4">
                <x-section-header :title="__('catalog.help.title')" :lead="__('catalog.help.text')" />
                <div data-hide-mobile-cta class="grid md:flex">
                    <x-button :href="\App\Support\LeadLink::to(\App\Enums\LeadType::Consultation, 'catalog_help')">{{ __('ui.cta.consultation') }}</x-button>
                </div>
            </div>
        </section>
    @endunless

    @if ($panelVisible)
        <dialog id="filter-sheet" data-filter-sheet aria-labelledby="filter-sheet-title" class="filter-sheet">
            <header class="flex min-h-12 items-center justify-between border-b border-line pl-4 pr-1">
                <h2 id="filter-sheet-title" class="text-[1.08rem] font-semibold">{{ __('catalog.filter.title') }}</h2>
                <button type="button" data-sheet-close aria-label="{{ __('catalog.filter.close') }}" class="grid size-12 cursor-pointer place-items-center text-ink">
                    <x-icon name="close" class="size-5" />
                </button>
            </header>
            <div data-sheet-body class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-4"></div>
            <footer class="grid grid-cols-[1fr_2fr] gap-2 border-t border-line p-3 pb-[calc(12px+env(safe-area-inset-bottom,0px))]">
                <x-button :href="$baseUrl" variant="ghost" class="px-2">{{ __('catalog.filter.reset_short') }}</x-button>
                <x-button type="submit" form="filter-form" class="px-2">{{ __('catalog.filter.show') }}</x-button>
            </footer>
        </dialog>
    @endif

    <x-compare-tray />
</x-layouts.app>
