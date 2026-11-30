{{-- Site search. Data: App\Services\SiteSearch. Result pages stay out of the index: noindex here, Disallow in robots.txt. --}}
@php
    use App\Enums\LeadType;
    use App\Services\SiteSearch;
    use App\Support\LeadLink;

    $crumbs = [['label' => __('ui.nav.home'), 'url' => route('home')], ['label' => __('ui.search.title'), 'url' => null]];
    $tooShort = $query !== '' && mb_strlen($query) < SiteSearch::MIN_LENGTH;
    $total = collect($groups)->sum(fn (array $results): int => count($results));
@endphp
<x-layouts.app :title="__('ui.search.title')" :description="__('ui.search.lead')" robots="noindex, follow">
    <div class="mx-auto max-w-[1160px] px-4 pb-13 md:pb-18">
        <x-breadcrumbs :items="$crumbs" class="pt-1" />

        <header class="flex flex-col gap-3 pb-6 pt-2">
            <h1 class="text-[2.15rem] md:text-[2.5rem] lg:text-[3rem]">{{ __('ui.search.title') }}</h1>
            <p class="max-w-[62ch] text-[1.02rem] text-muted">{{ __('ui.search.lead') }}</p>
        </header>

        <x-search-form :action="route('search')" :query="$query" id="search-page-q" class="max-w-[640px]" />

        @if ($tooShort)
            <p role="status" class="mt-6 text-muted">{{ __('ui.search.min_length', ['min' => SiteSearch::MIN_LENGTH]) }}</p>
        @elseif ($query !== '' && $total === 0)
            <div class="mt-8">
                <x-empty-state :title="__('ui.search.none_title')" :text="__('ui.search.none_text')">
                    <x-button :href="LeadLink::to(LeadType::Consultation, 'search_empty')">{{ __('ui.cta.consultation') }}</x-button>
                </x-empty-state>
            </div>
        @elseif ($total > 0)
            <p role="status" class="tag mt-6">{{ __('ui.search.results', ['count' => $total]) }}</p>

            @foreach ($groups as $group => $results)
                <section class="mt-8" aria-labelledby="search-group-{{ $group }}">
                    <h2 id="search-group-{{ $group }}" class="text-[1.3rem] md:text-[1.5rem]">{{ __('ui.search.group_'.$group) }}</h2>
                    <ul class="mt-2 flex flex-col">
                        @foreach ($results as $result)
                            <li class="border-b border-line last:border-b-0">
                                <a href="{{ $result['url'] }}" class="link-visited flex min-h-12 flex-col justify-center py-2 no-underline hover:text-red-text">
                                    <span class="font-medium">{{ $result['title'] }}</span>
                                    @if ($result['text'])
                                        <span class="line-clamp-2 text-[0.92rem] text-muted">{{ $result['text'] }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        @endif
    </div>
</x-layouts.app>
