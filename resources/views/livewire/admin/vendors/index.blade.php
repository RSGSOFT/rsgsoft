@php
    $cols = 'lg:grid-cols-[minmax(0,2.2fr)_minmax(0,1.4fr)_5.5rem_7rem_13rem]';
@endphp

<div class="flex flex-col gap-6">
    <x-admin.page-header :title="__('admin.vendors.title')" :create-href="route('admin.vendors.create')" :create-label="__('admin.vendors.create')" />

    <x-admin.flash :message="$flash" :type="$flashType" />

    <x-admin.list-toolbar :sort-options="$sortOptions" :per-page-options="$perPageOptions">
        <x-form.field name="active" type="select" :label="__('admin.common.filter_status')" wire:model.live="active">
            <option value="">{{ __('admin.common.all') }}</option>
            <option value="1">{{ __('admin.common.active') }}</option>
            <option value="0">{{ __('admin.common.inactive') }}</option>
        </x-form.field>
        <x-form.field name="market" type="select" :label="__('admin.vendors.market')" wire:model.live="market">
            <option value="">{{ __('admin.vendors.all_markets') }}</option>
            @foreach (\App\Enums\Market::cases() as $case)
                <option value="{{ $case->value }}">{{ $case->label() }}</option>
            @endforeach
        </x-form.field>
        <x-form.field name="partnerLevel" type="select" :label="__('admin.vendors.partner_level')" wire:model.live="partnerLevel">
            <option value="">{{ __('admin.vendors.all_partner_levels') }}</option>
            @foreach (\App\Enums\PartnerLevel::cases() as $case)
                <option value="{{ $case->value }}">{{ $case->label() }}</option>
            @endforeach
        </x-form.field>
    </x-admin.list-toolbar>

    <x-admin.record-list :cols="$cols" :empty="$vendors->isEmpty()" :headers="[
        __('admin.common.field_name'),
        __('admin.vendors.market').' / '.__('admin.vendors.partner_level'),
        __('admin.common.products_count'),
        __('admin.common.filter_status'),
        __('admin.common.actions'),
    ]">
        @foreach ($vendors as $vendor)
            <x-admin.record-row :cols="$cols" wire:key="vendor-{{ $vendor->id }}" data-row="{{ $vendor->slug }}">
                <div class="flex min-w-0 items-center gap-3">
                    @if ($vendor->logo)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($vendor->logo) }}" alt="" width="40" height="40" class="size-10 shrink-0 rounded-md border border-line bg-surface object-contain">
                    @else
                        <span class="grid size-10 shrink-0 place-items-center rounded-md border border-line font-display font-bold text-muted" aria-hidden="true">{{ mb_strtoupper(mb_substr($vendor->name, 0, 1)) }}</span>
                    @endif
                    <div class="flex min-w-0 flex-col gap-1">
                        <a href="{{ route('admin.vendors.edit', $vendor) }}" class="break-words font-semibold no-underline hover:text-red-text">{{ $vendor->name }}</a>
                        <span class="break-all font-mono text-[0.78rem] text-muted">{{ $vendor->slug }} · {{ $vendor->country }}</span>
                        <x-admin.missing-locales :missing="\App\Support\Translations::missingLocales($vendor, 'description')" />
                    </div>
                </div>
                <x-admin.cell :label="__('admin.vendors.market').' / '.__('admin.vendors.partner_level')">
                    {{ $vendor->market->label() }} · {{ $vendor->partner_level->label() }}
                </x-admin.cell>
                <x-admin.cell :label="__('admin.common.products_count')">{{ $vendor->products_count }}</x-admin.cell>
                <x-admin.cell :label="__('admin.common.filter_status')"><x-admin.active-badge :active="$vendor->is_active" /></x-admin.cell>
                <x-admin.row-actions :edit-href="route('admin.vendors.edit', $vendor)" :delete-id="$vendor->id" />
            </x-admin.record-row>
        @endforeach
    </x-admin.record-list>

    {{ $vendors->links() }}

    <x-admin.delete-dialog :label="$deletingLabel" />
</div>
