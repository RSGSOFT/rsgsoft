@props(['sortOptions' => [], 'perPageOptions' => [], 'searchPlaceholder' => null])

{{-- Search, extra filters (slot), sort and per-page for a catalog list. --}}
<x-card class="gap-4" data-list-toolbar>
    <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-4">
        <div class="md:col-span-2">
            <x-form.field name="search" type="search" :label="__('admin.common.search')" :placeholder="$searchPlaceholder ?? __('admin.common.search_placeholder')"
                          wire:model.live.debounce.300ms="search" autocomplete="off" />
        </div>

        {{ $slot }}

        @if (count($sortOptions) > 1)
            <x-form.field name="sort" type="select" :label="__('admin.common.sort')" wire:model.live="sort">
                @foreach ($sortOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-form.field>
        @endif

        <x-form.field name="perPage" type="select" :label="__('admin.common.per_page')" wire:model.live="perPage">
            @foreach ($perPageOptions as $option)
                <option value="{{ $option }}">{{ $option }}</option>
            @endforeach
        </x-form.field>
    </div>
</x-card>
