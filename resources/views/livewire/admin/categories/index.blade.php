@php
    $cols = 'lg:grid-cols-[minmax(0,2.2fr)_minmax(0,1.3fr)_5.5rem_7rem_13rem]';
@endphp

<div class="flex flex-col gap-6">
    <x-admin.page-header :title="__('admin.categories.title')" :create-href="route('admin.categories.create')" :create-label="__('admin.categories.create')" />

    <x-admin.flash :message="$flash" :type="$flashType" />

    <x-admin.list-toolbar :sort-options="$sortOptions" :per-page-options="$perPageOptions">
        <x-form.field name="active" type="select" :label="__('admin.common.filter_status')" wire:model.live="active">
            <option value="">{{ __('admin.common.all') }}</option>
            <option value="1">{{ __('admin.common.active') }}</option>
            <option value="0">{{ __('admin.common.inactive') }}</option>
        </x-form.field>
        <x-form.field name="level" type="select" :label="__('admin.categories.level')" wire:model.live="level">
            <option value="">{{ __('admin.categories.all_levels') }}</option>
            <option value="top">{{ __('admin.categories.level_top') }}</option>
            <option value="sub">{{ __('admin.categories.level_sub') }}</option>
        </x-form.field>
    </x-admin.list-toolbar>

    <x-admin.record-list :cols="$cols" :empty="$categories->isEmpty()" :headers="[
        __('admin.common.field_name'),
        __('admin.categories.parent'),
        __('admin.common.products_count'),
        __('admin.common.filter_status'),
        __('admin.common.actions'),
    ]">
        @foreach ($categories as $category)
            <x-admin.record-row :cols="$cols" wire:key="category-{{ $category->id }}" data-row="{{ $category->slug }}">
                <div class="flex min-w-0 flex-col gap-1">
                    <a href="{{ route('admin.categories.edit', $category) }}" class="break-words font-semibold no-underline hover:text-red-text">{{ $category->name }}</a>
                    <span class="break-all font-mono text-[0.78rem] text-muted">{{ $category->slug }}</span>
                    <x-admin.missing-locales :missing="\App\Support\Translations::missingLocales($category, 'name')" />
                </div>
                <x-admin.cell :label="__('admin.categories.parent')">
                    @if ($category->parent)
                        {{ $category->parent->name }}
                    @else
                        <span class="text-muted">{{ __('admin.categories.level_top') }}</span>
                        @if ($category->children_count > 0)
                            <span class="block text-[0.82rem] text-muted">{{ __('admin.categories.children') }}: {{ $category->children_count }}</span>
                        @endif
                    @endif
                </x-admin.cell>
                <x-admin.cell :label="__('admin.common.products_count')">{{ $category->products_count }}</x-admin.cell>
                <x-admin.cell :label="__('admin.common.filter_status')"><x-admin.active-badge :active="$category->is_active" /></x-admin.cell>
                <x-admin.row-actions :edit-href="route('admin.categories.edit', $category)" :delete-id="$category->id" />
            </x-admin.record-row>
        @endforeach
    </x-admin.record-list>

    {{ $categories->links() }}

    <x-admin.delete-dialog :label="$deletingLabel" />
</div>
