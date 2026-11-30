@php
    $cols = 'lg:grid-cols-[minmax(0,1.8fr)_minmax(0,1.5fr)_minmax(0,1.7fr)_8rem_8rem]';
@endphp

<div class="flex flex-col gap-6">
    <x-admin.page-header :title="__('admin.leads.title')" />

    <x-admin.flash :message="$flash" />

    <x-admin.list-toolbar :per-page-options="$perPageOptions" :search-placeholder="__('admin.leads.search_placeholder')">
        <x-form.field name="status" type="select" :label="__('admin.leads.status')" wire:model.live="status">
            <option value="">{{ __('admin.leads.all_statuses') }}</option>
            @foreach (\App\Enums\LeadStatus::cases() as $case)
                <option value="{{ $case->value }}">{{ $case->label() }}</option>
            @endforeach
        </x-form.field>
        <x-form.field name="type" type="select" :label="__('admin.leads.type')" wire:model.live="type">
            <option value="">{{ __('admin.leads.all_types') }}</option>
            @foreach (\App\Enums\LeadType::cases() as $case)
                <option value="{{ $case->value }}">{{ $case->label() }}</option>
            @endforeach
        </x-form.field>
        <x-form.field name="product" type="select" :label="__('admin.leads.product')" wire:model.live="product">
            <option value="">{{ __('admin.leads.all_products') }}</option>
            @foreach ($products as $option)
                <option value="{{ $option->id }}">{{ $option->name }}{{ $option->trashed() ? ' ('.__('admin.leads.product_deleted').')' : '' }}</option>
            @endforeach
        </x-form.field>
        <x-form.field name="vendor" type="select" :label="__('admin.leads.vendor')" wire:model.live="vendor">
            <option value="">{{ __('admin.leads.all_vendors') }}</option>
            @foreach ($vendors as $option)
                <option value="{{ $option->id }}">{{ $option->name }}</option>
            @endforeach
        </x-form.field>
        <x-form.field name="dateFrom" type="date" :label="__('admin.leads.date_from')" wire:model.live="dateFrom" />
        <x-form.field name="dateTo" type="date" :label="__('admin.leads.date_to')" wire:model.live="dateTo" />
        @if ($hasFilters)
            <div class="flex items-end">
                <x-button variant="ghost" class="w-full" wire:click="resetFilters" data-reset-filters>{{ __('admin.leads.reset_filters') }}</x-button>
            </div>
        @endif
    </x-admin.list-toolbar>

    <x-admin.record-list :cols="$cols" :empty="$leads->isEmpty()" :empty-hint="__('admin.leads.empty_hint')" :headers="[
        __('admin.leads.customer'),
        __('admin.leads.contacts'),
        __('admin.leads.type').' / '.__('admin.leads.product'),
        __('admin.leads.status'),
        __('admin.common.actions'),
    ]">
        @foreach ($leads as $lead)
            <x-admin.record-row :cols="$cols" wire:key="lead-{{ $lead->id }}" data-row="lead-{{ $lead->id }}">
                <div class="flex min-w-0 flex-col gap-1">
                    <a href="{{ route('admin.leads.edit', $lead) }}" class="break-words font-semibold no-underline hover:text-red-text">{{ $lead->name }}</a>
                    @if ($lead->company)
                        <span class="break-words text-[0.94rem]">{{ $lead->company }}</span>
                    @endif
                    <time datetime="{{ $lead->created_at->toIso8601String() }}" class="font-mono text-[0.78rem] text-muted">{{ $lead->created_at->format('d.m.Y H:i') }}</time>
                </div>
                <x-admin.cell :label="__('admin.leads.contacts')">
                    <span class="flex flex-col gap-0.5">
                        <span class="font-mono text-[0.94rem]">{{ $lead->phone }}</span>
                        @if ($lead->email)
                            <span class="break-all text-[0.94rem] text-muted">{{ $lead->email }}</span>
                        @endif
                    </span>
                </x-admin.cell>
                <x-admin.cell :label="__('admin.leads.type').' / '.__('admin.leads.product')">
                    <span class="flex flex-col gap-0.5">
                        <span data-lead-type="{{ $lead->type->value }}">{{ $lead->type->label() }}</span>
                        @if ($lead->product)
                            <span class="text-[0.94rem] text-muted">{{ $lead->product->name }}{{ $lead->vendor ? ' · '.$lead->vendor->name : '' }}</span>
                        @elseif ($lead->vendor)
                            <span class="text-[0.94rem] text-muted">{{ $lead->vendor->name }}</span>
                        @endif
                    </span>
                </x-admin.cell>
                <x-admin.cell :label="__('admin.leads.status')">
                    <x-admin.lead-status :status="$lead->status" />
                </x-admin.cell>
                <div class="grid grid-cols-1 gap-2 lg:flex lg:justify-end">
                    <x-button :href="route('admin.leads.edit', $lead)" variant="ghost" class="px-4" data-open-lead>{{ __('admin.leads.open') }}</x-button>
                </div>
            </x-admin.record-row>
        @endforeach
    </x-admin.record-list>

    {{ $leads->links() }}
</div>
