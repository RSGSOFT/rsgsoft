{{-- Compare page (catalog spec §7). $page is App\Services\ComparePage: public data only, no models. --}}
@php
    $empty = $page->isEmpty();
    $headerCta = ['label' => __('ui.cta.consultation'), 'href' => $page->helpLeadUrl, 'variant' => 'ghost'];
    // Phone: the table is a grid of rows (compare-table in app.css), so the roles are written out; --n is the column count.
    $cell = 'px-2 pb-2 align-top text-[0.82rem] leading-[1.3] [overflow-wrap:anywhere] md:p-3 md:text-[0.92rem]';
    $rowLabel = 'px-2 pt-2 text-left text-[0.88rem] font-medium md:p-3 md:align-top md:text-[0.92rem]';
    $groupLabel = 'eyebrow px-2 pb-2 pt-4 text-left md:px-3';
    $legend = [...\App\Enums\FeatureValue::cases(), null];
@endphp
<x-layouts.app :title="$page->seo['title']" :description="$page->seo['description']" :robots="$page->seo['robots']" :canonical="$page->seo['canonical']" :headerCta="$headerCta">
    <x-slot:mobileCta>
        <x-button :href="$page->helpLeadUrl" :variant="$empty ? 'ghost' : 'primary'" full compact>{{ __('ui.cta.consultation') }}</x-button>
    </x-slot:mobileCta>

    <section data-compare-page data-url="{{ route('compare', [], false) }}">
        <div class="mx-auto max-w-[1160px] px-4 pb-13 md:pb-18">
            <x-breadcrumbs :items="$page->breadcrumbs" class="pt-1" />

            <header class="flex flex-wrap items-baseline gap-x-4 gap-y-1 pb-4 pt-2">
                <h1 class="text-[2.15rem] md:text-[2.5rem] lg:text-[3rem]">{{ $page->seo['title'] }}</h1>
                @unless ($empty)
                    <p class="font-mono text-[0.88rem]">{{ $page->count }} / {{ $page->max }}</p>
                @endunless
            </header>

            @if ($page->missingMessage)
                <x-status-message class="mb-4" data-compare-missing="{{ implode(',', $page->missing) }}">{{ $page->missingMessage }}</x-status-message>
            @endif

            @if ($empty)
                <x-empty-state :title="__('catalog.compare.empty_title')" :text="__('catalog.compare.empty_text')">
                    <x-button :href="$page->browseUrl">{{ __('catalog.compare.browse') }}</x-button>
                    <x-button :href="$page->helpLeadUrl" variant="ghost">{{ __('ui.cta.consultation') }}</x-button>
                </x-empty-state>
            @else
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 pb-2">
                    @if ($page->addUrl)
                        <x-button :href="$page->addUrl" variant="ghost" compact>{{ __('catalog.compare.add') }}</x-button>
                    @endif
                    <a href="{{ $page->clearUrl }}" data-compare-clear class="inline-flex min-h-12 items-center px-2 text-muted underline underline-offset-[3px] hover:text-ink">{{ __('catalog.compare.clear') }}</a>
                </div>

                <ul class="flex flex-wrap gap-x-4 pb-3 text-[0.82rem]">
                    @foreach ($legend as $value)
                        <li>
                            @if ($value)
                                <x-feature-value :value="$value" />
                            @else
                                <span class="font-mono text-muted"><span aria-hidden="true">—</span> {{ __('catalog.compare.legend_unknown') }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>

                <table role="table" style="--n: {{ $page->count }}" @class(['compare-table w-full table-fixed border border-line bg-surface', 'max-w-[640px]' => $page->count === 1])>
                    <caption class="sr-only">{{ $page->seo['title'] }}</caption>
                    <thead role="rowgroup" class="sticky top-[65px] z-10 bg-surface">
                        <tr role="row" class="border-b border-line">
                            <td role="cell" aria-hidden="true" class="bg-surface max-md:hidden md:w-[28%]"></td>
                            @foreach ($page->columns as $column)
                                <th scope="col" role="columnheader" class="bg-surface p-2 text-left align-top md:p-3">
                                    <div class="flex flex-col md:flex-row md:items-start md:justify-between md:gap-2">
                                        <a href="{{ $column['url'] }}" class="line-clamp-3 min-h-12 text-[0.82rem] font-semibold leading-[1.25] text-ink [overflow-wrap:anywhere] md:line-clamp-none md:text-base">{{ $column['name'] }}</a>
                                        <a href="{{ $column['removeUrl'] }}" data-compare-remove data-slug="{{ $column['slug'] }}" aria-label="{{ $column['removeLabel'] }}"
                                           class="-ml-3 grid size-12 shrink-0 place-items-center text-muted hover:text-ink md:ml-0 md:-mr-3 md:-mt-3">
                                            <x-icon name="close" />
                                        </a>
                                    </div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody role="rowgroup">
                        <tr role="row" class="border-b border-line">
                            <th scope="rowgroup" role="rowheader" colspan="{{ $page->count + 1 }}" class="{{ $groupLabel }}">{{ __('catalog.compare.overview') }}</th>
                        </tr>
                        @foreach ($page->overview as $row)
                            <tr role="row" class="border-b border-line last:border-b-0">
                                <th scope="row" role="rowheader" class="{{ $rowLabel }}">{{ $row['label'] }}</th>
                                @foreach ($row['cells'] as $value)
                                    <td role="cell" class="{{ $cell }}">
                                        @if ($row['key'] === 'price')
                                            @if ($value['comingSoon'])
                                                <x-status-pill status="coming_soon" />
                                            @else
                                                <x-price-line :card="(object) $value" />
                                            @endif
                                        @elseif ($value === null)
                                            <x-feature-value top />
                                        @else
                                            <span @class(['font-mono' => $row['key'] !== 'vendor'])>{{ $value }}</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>

                    @foreach ($page->featureGroups as $group)
                        <tbody role="rowgroup">
                            <tr role="row" class="border-b border-line">
                                <th scope="rowgroup" role="rowheader" colspan="{{ $page->count + 1 }}" class="{{ $groupLabel }}">{{ $group['name'] }}</th>
                            </tr>
                            @foreach ($group['rows'] as $row)
                                <tr role="row" class="border-b border-line last:border-b-0">
                                    <th scope="row" role="rowheader" class="{{ $rowLabel }}">{{ $row['name'] }}</th>
                                    @foreach ($row['cells'] as $value)
                                        <td role="cell" class="{{ $cell }}">
                                            <x-feature-value :value="$value['value']" top />
                                            @if ($value['note'])
                                                <p class="mt-0.5 text-[0.82rem] text-muted">{{ $value['note'] }}</p>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach

                    <tfoot role="rowgroup">
                        <tr role="row" class="border-t border-line">
                            <td role="cell" aria-hidden="true" class="max-md:hidden"></td>
                            @foreach ($page->columns as $column)
                                @php($action = $column['action'])
                                <td role="cell" class="p-2 pb-1 align-top md:p-3">
                                    {{-- All ghost: the view keeps one red button (the help band). On phones the name is visible, from md up it is read out. --}}
                                    <x-button :href="$action['href']" variant="ghost" full compact class="text-center text-[0.88rem] md:text-[0.92rem]"
                                              :rel="$action['external'] ? 'sponsored nofollow noopener' : null"
                                              :target="$action['external'] ? '_blank' : null">
                                        <span class="md:sr-only">{{ $column['name'] }}:</span>
                                        <span>{{ $action['label'] }}</span>
                                        @if ($action['external'])
                                            <x-icon name="external" />
                                            <span class="sr-only">{{ __('catalog.a11y.new_tab') }}</span>
                                        @endif
                                    </x-button>
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                </table>

                @unless ($page->hasFeatures)
                    <p class="mt-4 text-muted">{{ __('catalog.compare.no_features') }}</p>
                @endunless
            @endif
        </div>

        @unless ($empty)
            <div class="band-surface border-t border-line bg-surface py-13 md:py-18">
                <div class="mx-auto max-w-[1160px] px-4">
                    <x-section-header :title="__('catalog.help.title')" :lead="__('catalog.help.text')" />
                    <div data-hide-mobile-cta class="grid md:flex">
                        <x-button :href="$page->helpLeadUrl">{{ __('ui.cta.consultation') }}</x-button>
                    </div>
                </div>
            </div>
        @endunless
    </section>
</x-layouts.app>
