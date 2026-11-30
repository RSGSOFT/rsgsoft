@php
    $cols = 'lg:grid-cols-[minmax(0,3fr)_5.5rem_13rem]';
@endphp

<div class="flex flex-col gap-6">
    <x-admin.page-header :title="__('admin.hardware_types.title')" :create-href="route('admin.hardware-types.create')" :create-label="__('admin.hardware_types.create')" />

    <x-admin.flash :message="$flash" :type="$flashType" />

    <x-admin.list-toolbar :sort-options="$sortOptions" :per-page-options="$perPageOptions" />

    <x-admin.record-list :cols="$cols" :empty="$hardwareTypes->isEmpty()" :headers="[
        __('admin.common.field_name'),
        __('admin.common.products_count'),
        __('admin.common.actions'),
    ]">
        @foreach ($hardwareTypes as $hardwareType)
            <x-admin.record-row :cols="$cols" wire:key="hardware-type-{{ $hardwareType->id }}" data-row="{{ $hardwareType->slug }}">
                <div class="flex min-w-0 flex-col gap-1">
                    <a href="{{ route('admin.hardware-types.edit', $hardwareType) }}" class="break-words font-semibold no-underline hover:text-red-text">{{ $hardwareType->name }}</a>
                    <span class="break-all font-mono text-[0.78rem] text-muted">{{ $hardwareType->slug }}</span>
                    <x-admin.missing-locales :missing="\App\Support\Translations::missingLocales($hardwareType, 'name')" />
                </div>
                <x-admin.cell :label="__('admin.common.products_count')">{{ $hardwareType->products_count }}</x-admin.cell>
                <x-admin.row-actions :edit-href="route('admin.hardware-types.edit', $hardwareType)" :delete-id="$hardwareType->id" />
            </x-admin.record-row>
        @endforeach
    </x-admin.record-list>

    {{ $hardwareTypes->links() }}

    <x-admin.delete-dialog :label="$deletingLabel" />
</div>
