@php
    $cols = 'lg:grid-cols-[minmax(0,2.5fr)_6rem_7rem_13rem]';
@endphp

<div class="flex flex-col gap-6">
    <x-admin.page-header :title="$featureGroup ? __('admin.feature_groups.edit_title', ['name' => $featureGroup->name]) : __('admin.feature_groups.create_title')"
                         :back-href="route('admin.feature-groups.index')" />

    <x-admin.flash :message="$flash" :type="$flashType" />

    @if (collect($errors->keys())->contains(fn (string $key) => str_starts_with($key, 'form.')))
        <x-status-message type="error" data-form-errors>{{ __('admin.common.errors_summary') }}</x-status-message>
    @endif

    <form wire:submit="save" class="flex flex-col gap-4" novalidate>
        <x-card class="gap-4">
            <x-admin.locale-tabs :fields="[
                ['key' => 'name', 'label' => __('admin.common.field_name'), 'required' => true],
            ]" />

            <div class="grid gap-4 md:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <x-form.field name="form.sort_order" type="number" min="0" inputmode="numeric" :label="__('admin.common.field_sort_order')" wire:model="form.sort_order" />
                    <p class="text-[0.82rem] text-muted">{{ __('admin.common.sort_order_hint') }}</p>
                </div>
            </div>
        </x-card>

        <div class="flex flex-col-reverse gap-2 md:flex-row md:justify-end">
            <x-button :href="route('admin.feature-groups.index')" variant="ghost">{{ __('admin.common.cancel') }}</x-button>
            <x-button type="submit" wire:loading.attr="disabled" wire:target="save">{{ __('admin.common.save') }}</x-button>
        </div>
    </form>

    <section class="flex flex-col gap-4 border-t border-line pt-6" aria-labelledby="features-heading" data-features-section>
        <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
            <div class="flex flex-col gap-1">
                <h2 id="features-heading" class="text-[1.4rem]">{{ __('admin.feature_groups.features') }}</h2>
                <p class="max-w-[62ch] text-muted">{{ $featureGroup ? __('admin.feature_groups.features_hint') : __('admin.feature_groups.features_after_save') }}</p>
            </div>
            @if ($featureGroup && ! $editingFeature)
                <x-button wire:click="addFeature" class="w-full md:w-auto" data-add-feature>
                    <span aria-hidden="true">+</span> {{ __('admin.feature_groups.add_feature') }}
                </x-button>
            @endif
        </div>

        @if ($featureGroup && $editingFeature)
            <x-card highlight class="gap-4" data-feature-form wire:key="feature-form-{{ $featureId ?? 'new' }}">
                <h3>{{ $featureId ? __('admin.feature_groups.edit_feature') : __('admin.feature_groups.new_feature') }}</h3>

                <form wire:submit="saveFeature" class="flex flex-col gap-4" novalidate>
                    <x-admin.locale-tabs prefix="featureForm" :fields="[
                        ['key' => 'name', 'label' => __('admin.common.field_name'), 'required' => true, 'live' => $featureForm->suggestSlug],
                        ['key' => 'description', 'label' => __('admin.common.field_description'), 'type' => 'textarea'],
                    ]" />

                    <div class="grid gap-4 md:grid-cols-2">
                        @include('livewire.admin.partials.slug-field', ['prefix' => 'featureForm', 'editing' => $featureId !== null])
                        <x-form.field name="featureForm.sort_order" type="number" min="0" inputmode="numeric" :label="__('admin.common.field_sort_order')" wire:model="featureForm.sort_order" />
                    </div>

                    <div class="flex flex-col-reverse gap-2 md:flex-row md:justify-end">
                        <x-button variant="ghost" wire:click="cancelFeature">{{ __('admin.common.cancel') }}</x-button>
                        <x-button type="submit" wire:loading.attr="disabled" wire:target="saveFeature">{{ __('admin.feature_groups.save_feature') }}</x-button>
                    </div>
                </form>
            </x-card>
        @endif

        @if ($featureGroup)
            @if ($features->isEmpty())
                <x-card data-no-features><p class="text-muted">{{ __('admin.feature_groups.no_features') }}</p></x-card>
            @else
                <x-admin.record-list :cols="$cols" :headers="[
                    __('admin.common.field_name'),
                    __('admin.common.field_sort_order'),
                    __('admin.feature_groups.used_in_products'),
                    __('admin.common.actions'),
                ]">
                    @foreach ($features as $feature)
                        <x-admin.record-row :cols="$cols" wire:key="feature-{{ $feature->id }}" data-row="{{ $feature->slug }}">
                            <div class="flex min-w-0 flex-col gap-1">
                                <span class="break-words font-semibold">{{ $feature->name }}</span>
                                <span class="break-all font-mono text-[0.78rem] text-muted">{{ $feature->slug }}</span>
                                <x-admin.missing-locales :missing="\App\Support\Translations::missingLocales($feature, 'name')" />
                            </div>
                            <x-admin.cell :label="__('admin.common.field_sort_order')">{{ $feature->sort_order }}</x-admin.cell>
                            <x-admin.cell :label="__('admin.feature_groups.used_in_products')">{{ $feature->products_count }}</x-admin.cell>
                            <x-admin.row-actions :edit-action="'editFeature('.$feature->id.')'" :delete-id="$feature->id" delete-action="confirmDeleteFeature" />
                        </x-admin.record-row>
                    @endforeach
                </x-admin.record-list>
            @endif
        @endif
    </section>

    <x-admin.delete-dialog :label="$deletingLabel" confirm="deleteFeature" cancel="cancelDeleteFeature" />
</div>
