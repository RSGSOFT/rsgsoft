@php
    $cols = 'lg:grid-cols-[minmax(0,2.5fr)_minmax(0,1.2fr)_5.5rem_13rem]';
@endphp

<div class="flex flex-col gap-6">
    <x-admin.page-header :title="__('admin.integrations.title')" :create-href="route('admin.integrations.create')" :create-label="__('admin.integrations.create')" />

    <x-admin.flash :message="$flash" :type="$flashType" />

    <x-admin.list-toolbar :sort-options="$sortOptions" :per-page-options="$perPageOptions">
        <x-form.field name="type" type="select" :label="__('admin.integrations.type')" wire:model.live="type">
            <option value="">{{ __('admin.integrations.all_types') }}</option>
            @foreach (\App\Enums\IntegrationType::cases() as $case)
                <option value="{{ $case->value }}">{{ $case->label() }}</option>
            @endforeach
        </x-form.field>
    </x-admin.list-toolbar>

    <x-admin.record-list :cols="$cols" :empty="$integrations->isEmpty()" :headers="[
        __('admin.common.field_name'),
        __('admin.integrations.type'),
        __('admin.common.products_count'),
        __('admin.common.actions'),
    ]">
        @foreach ($integrations as $integration)
            <x-admin.record-row :cols="$cols" wire:key="integration-{{ $integration->id }}" data-row="{{ $integration->slug }}">
                <div class="flex min-w-0 flex-col gap-1">
                    <a href="{{ route('admin.integrations.edit', $integration) }}" class="break-words font-semibold no-underline hover:text-red-text">{{ $integration->name }}</a>
                    <span class="break-all font-mono text-[0.78rem] text-muted">{{ $integration->slug }}</span>
                </div>
                <x-admin.cell :label="__('admin.integrations.type')">{{ $integration->type->label() }}</x-admin.cell>
                <x-admin.cell :label="__('admin.common.products_count')">{{ $integration->products_count }}</x-admin.cell>
                <x-admin.row-actions :edit-href="route('admin.integrations.edit', $integration)" :delete-id="$integration->id" />
            </x-admin.record-row>
        @endforeach
    </x-admin.record-list>

    {{ $integrations->links() }}

    <x-admin.delete-dialog :label="$deletingLabel" />
</div>
