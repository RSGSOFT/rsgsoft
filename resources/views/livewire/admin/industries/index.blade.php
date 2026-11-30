@php
    $cols = 'lg:grid-cols-[minmax(0,2.5fr)_6rem_5.5rem_13rem]';
@endphp

<div class="flex flex-col gap-6">
    <x-admin.page-header :title="__('admin.industries.title')" :create-href="route('admin.industries.create')" :create-label="__('admin.industries.create')" />

    <x-admin.flash :message="$flash" :type="$flashType" />

    <x-admin.list-toolbar :sort-options="$sortOptions" :per-page-options="$perPageOptions" />

    <x-admin.record-list :cols="$cols" :empty="$industries->isEmpty()" :headers="[
        __('admin.common.field_name'),
        __('admin.common.field_sort_order'),
        __('admin.common.products_count'),
        __('admin.common.actions'),
    ]">
        @foreach ($industries as $industry)
            <x-admin.record-row :cols="$cols" wire:key="industry-{{ $industry->id }}" data-row="{{ $industry->slug }}">
                <div class="flex min-w-0 flex-col gap-1">
                    <a href="{{ route('admin.industries.edit', $industry) }}" class="break-words font-semibold no-underline hover:text-red-text">{{ $industry->name }}</a>
                    <span class="break-all font-mono text-[0.78rem] text-muted">{{ $industry->slug }}</span>
                    <x-admin.missing-locales :missing="\App\Support\Translations::missingLocales($industry, 'name')" />
                </div>
                <x-admin.cell :label="__('admin.common.field_sort_order')">{{ $industry->sort_order }}</x-admin.cell>
                <x-admin.cell :label="__('admin.common.products_count')">{{ $industry->products_count }}</x-admin.cell>
                <x-admin.row-actions :edit-href="route('admin.industries.edit', $industry)" :delete-id="$industry->id" />
            </x-admin.record-row>
        @endforeach
    </x-admin.record-list>

    {{ $industries->links() }}

    <x-admin.delete-dialog :label="$deletingLabel" />
</div>
