@php
    $cols = 'lg:grid-cols-[minmax(0,2.5fr)_6rem_5.5rem_13rem]';
@endphp

<div class="flex flex-col gap-6">
    <x-admin.page-header :title="__('admin.feature_groups.title')" :create-href="route('admin.feature-groups.create')" :create-label="__('admin.feature_groups.create')" />

    <x-admin.flash :message="$flash" :type="$flashType" />

    <x-admin.list-toolbar :sort-options="$sortOptions" :per-page-options="$perPageOptions" />

    <x-admin.record-list :cols="$cols" :empty="$featureGroups->isEmpty()" :headers="[
        __('admin.common.field_name'),
        __('admin.common.field_sort_order'),
        __('admin.feature_groups.features'),
        __('admin.common.actions'),
    ]">
        @foreach ($featureGroups as $featureGroup)
            <x-admin.record-row :cols="$cols" wire:key="feature-group-{{ $featureGroup->id }}" data-row="feature-group-{{ $featureGroup->id }}">
                <div class="flex min-w-0 flex-col gap-1">
                    <a href="{{ route('admin.feature-groups.edit', $featureGroup) }}" class="break-words font-semibold no-underline hover:text-red-text">{{ $featureGroup->name }}</a>
                    <x-admin.missing-locales :missing="\App\Support\Translations::missingLocales($featureGroup, 'name')" />
                </div>
                <x-admin.cell :label="__('admin.common.field_sort_order')">{{ $featureGroup->sort_order }}</x-admin.cell>
                <x-admin.cell :label="__('admin.feature_groups.features')">{{ $featureGroup->features_count }}</x-admin.cell>
                <x-admin.row-actions :edit-href="route('admin.feature-groups.edit', $featureGroup)" :delete-id="$featureGroup->id" />
            </x-admin.record-row>
        @endforeach
    </x-admin.record-list>

    {{ $featureGroups->links() }}

    <x-admin.delete-dialog :label="$deletingLabel" />
</div>
