@props(['panel', 'filters', 'action'])

{{-- The one #filter-form node: desktop panel, mobile sheet body and no-JS fallback. A real GET form with an explicit Apply. --}}
<form id="filter-form" method="get" action="{{ $action }}#results" {{ $attributes }}>
    @if ($filters->sort !== \App\Enums\SolutionSort::Featured)
        <input type="hidden" name="sort" value="{{ $filters->sort->value }}">
    @endif

    @foreach ($panel['groups'] as $group)
        <x-filter-group :group="$group" />
    @endforeach

    @if ($panel['priced'])
        <div class="border-b border-line">
            <label class="flex min-h-12 cursor-pointer items-center gap-3 hover:text-red-text">
                <input type="checkbox" class="check" name="priced" value="1" @checked($panel['priced']['selected'])>
                <span>{{ __('catalog.filter.priced') }}</span>
            </label>
        </div>
    @endif

    <div data-apply class="sticky bottom-0 bg-surface pb-1 pt-3 md:[html.has-tray_&]:bottom-[76px]">
        <x-button type="submit" variant="ghost" full>{{ __('catalog.filter.apply') }}</x-button>
    </div>
</form>
