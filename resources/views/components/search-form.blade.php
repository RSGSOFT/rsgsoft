@props(['action', 'query' => '', 'id' => 'search-q'])

{{-- A plain GET form, so it works without JS and on the 404 page, which renders outside the locale routes. --}}
<form method="get" action="{{ $action }}" role="search" {{ $attributes->class('flex gap-2') }}>
    <label for="{{ $id }}" class="sr-only">{{ __('ui.search.label') }}</label>
    <input id="{{ $id }}" type="search" name="q" value="{{ $query }}" maxlength="{{ \App\Services\SiteSearch::MAX_LENGTH }}" placeholder="{{ __('ui.search.placeholder') }}"
           class="min-h-12 min-w-0 flex-1 rounded-[10px] border border-line bg-surface px-3.5 text-ink placeholder:text-muted">
    <x-button type="submit" variant="ghost" class="shrink-0">{{ __('ui.search.submit') }}</x-button>
</form>
