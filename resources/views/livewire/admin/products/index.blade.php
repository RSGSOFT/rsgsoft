@php
    $cols = 'lg:grid-cols-[minmax(0,2.2fr)_minmax(0,1.6fr)_8rem_5rem_13rem]';
    $showingTrash = $trashed === 'only';
@endphp

<div class="flex flex-col gap-6">
    <x-admin.page-header :title="__('admin.products.title')" :create-href="route('admin.products.create')" :create-label="__('admin.products.create')" />

    <x-admin.flash :message="$flash" :type="$flashType" />

    <x-admin.list-toolbar :sort-options="$sortOptions" :per-page-options="$perPageOptions">
        <x-form.field name="status" type="select" :label="__('admin.products.status')" wire:model.live="status">
            <option value="">{{ __('admin.products.all_statuses') }}</option>
            @foreach (\App\Enums\ProductStatus::cases() as $case)
                <option value="{{ $case->value }}">{{ $case->label() }}</option>
            @endforeach
        </x-form.field>
        <x-form.field name="vendor" type="select" :label="__('admin.products.vendor')" wire:model.live="vendor">
            <option value="">{{ __('admin.products.all_vendors') }}</option>
            @foreach ($vendors as $option)
                <option value="{{ $option->id }}">{{ $option->name }}</option>
            @endforeach
        </x-form.field>
        <x-form.field name="category" type="select" :label="__('admin.products.category')" wire:model.live="category">
            <option value="">{{ __('admin.products.all_categories') }}</option>
            @foreach ($categoryOptions as $option)
                <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
            @endforeach
        </x-form.field>
        <x-form.field name="featured" type="select" :label="__('admin.products.featured')" wire:model.live="featured">
            <option value="">{{ __('admin.common.all') }}</option>
            <option value="1">{{ __('admin.products.featured_only') }}</option>
            <option value="0">{{ __('admin.products.not_featured') }}</option>
        </x-form.field>
        <x-form.field name="deployment" type="select" :label="__('admin.products.deployment')" wire:model.live="deployment">
            <option value="">{{ __('admin.products.all_deployments') }}</option>
            @foreach (\App\Enums\Deployment::cases() as $case)
                <option value="{{ $case->value }}">{{ $case->label() }}</option>
            @endforeach
        </x-form.field>
        <x-form.field name="salesModel" type="select" :label="__('admin.products.sales_model')" wire:model.live="salesModel">
            <option value="">{{ __('admin.products.all_sales_models') }}</option>
            @foreach (\App\Enums\SalesModel::cases() as $case)
                <option value="{{ $case->value }}">{{ $case->label() }}</option>
            @endforeach
        </x-form.field>
        <x-form.field name="trashed" type="select" :label="__('admin.products.show')" wire:model.live="trashed">
            <option value="">{{ __('admin.products.show_current') }}</option>
            <option value="only">{{ __('admin.products.show_deleted') }}</option>
        </x-form.field>
    </x-admin.list-toolbar>

    @if ($showingTrash)
        <p class="text-muted" data-trash-note>{{ __('admin.products.deleted_hint') }}</p>
    @endif

    <x-admin.record-list :cols="$cols" :empty="$products->isEmpty()" :headers="[
        __('admin.common.field_name'),
        __('admin.products.vendor').' / '.__('admin.products.category'),
        __('admin.products.status'),
        __('admin.products.editions_count'),
        __('admin.common.actions'),
    ]">
        @foreach ($products as $product)
            @php
                /* A language counts as missing when the tagline or the description has no text in it. */
                $missing = array_merge(
                    \App\Support\Translations::missingLocales($product, 'tagline'),
                    \App\Support\Translations::missingLocales($product, 'description'),
                );
                $missing = array_values(array_intersect(\App\Enums\Locale::values(), $missing));
            @endphp
            <x-admin.record-row :cols="$cols" wire:key="product-{{ $product->id }}" data-row="{{ $product->slug }}">
                <div class="flex min-w-0 flex-col gap-1">
                    @if ($showingTrash)
                        <span class="break-words font-semibold">{{ $product->name }}</span>
                    @else
                        <a href="{{ route('admin.products.edit', $product) }}" class="break-words font-semibold no-underline hover:text-red-text">{{ $product->name }}</a>
                    @endif
                    <span class="break-all font-mono text-[0.78rem] text-muted">{{ $product->slug }}</span>
                    <x-admin.missing-locales :missing="$missing" />
                </div>
                <x-admin.cell :label="__('admin.products.vendor').' / '.__('admin.products.category')">
                    {{ $product->vendor?->name }} · {{ $product->category?->name }}
                </x-admin.cell>
                <x-admin.cell :label="__('admin.products.status')">
                    <span class="flex flex-wrap items-center gap-1.5">
                        <x-admin.product-status :status="$product->status" />
                        <span class="tag" data-sales-model="{{ $product->sales_model->value }}">{{ $product->sales_model->label() }}</span>
                        @if ($product->is_featured)
                            <span class="tag text-red-text" data-featured>{{ __('admin.products.featured_badge') }}</span>
                        @endif
                    </span>
                </x-admin.cell>
                <x-admin.cell :label="__('admin.products.editions_count')">{{ $product->editions_count }}</x-admin.cell>
                @if ($showingTrash)
                    <div class="grid grid-cols-1 gap-2 lg:flex lg:justify-end">
                        <x-button variant="ghost" class="px-4" wire:click="restore({{ (int) $product->id }})" data-restore-button>{{ __('admin.products.restore') }}</x-button>
                    </div>
                @else
                    <x-admin.row-actions :edit-href="route('admin.products.edit', $product)" :delete-id="$product->id" />
                @endif
            </x-admin.record-row>
        @endforeach
    </x-admin.record-list>

    {{ $products->links() }}

    <x-admin.delete-dialog :label="$deletingLabel" :text="$deletingLabel === null ? null : __('admin.products.delete_text', ['name' => $deletingLabel])">
        @if ($deletingLeads > 0)
            <x-status-message type="error" data-delete-leads-warning>{{ __('admin.products.delete_leads_warning', ['count' => $deletingLeads]) }}</x-status-message>
        @endif
    </x-admin.delete-dialog>
</div>
