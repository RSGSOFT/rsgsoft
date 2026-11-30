<div class="flex flex-col gap-6">
    <x-admin.page-header :title="$category ? __('admin.categories.edit_title', ['name' => $category->name]) : __('admin.categories.create_title')"
                         :back-href="route('admin.categories.index')" />

    @include('livewire.admin.partials.form-errors')

    <form wire:submit="save" class="flex flex-col gap-4" novalidate>
        <x-card class="gap-4">
            <x-admin.locale-tabs :fields="[
                ['key' => 'name', 'label' => __('admin.common.field_name'), 'required' => true, 'live' => $form->suggestSlug],
                ['key' => 'description', 'label' => __('admin.common.field_description'), 'type' => 'textarea'],
            ]" />
        </x-card>

        <x-card class="gap-4">
            <div class="grid gap-4 md:grid-cols-2">
                @include('livewire.admin.partials.slug-field', ['prefix' => 'form', 'editing' => $category !== null])

                <div class="flex flex-col gap-1.5">
                    <x-form.field name="form.parent_id" type="select" :label="__('admin.categories.parent')" wire:model="form.parent_id"
                                  :disabled="$hasChildren" aria-describedby="category-parent-hint">
                        <option value="">{{ __('admin.categories.top_level') }}</option>
                        @foreach ($parentOptions as $option)
                            <option value="{{ $option->id }}">{{ $option->name }}</option>
                        @endforeach
                    </x-form.field>
                    <p id="category-parent-hint" class="text-[0.82rem] text-muted">
                        {{ $hasChildren ? __('admin.categories.has_children_hint') : __('admin.categories.parent_hint') }}
                    </p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <x-form.field name="form.icon" :label="__('admin.common.field_icon')" wire:model="form.icon" autocomplete="off" />
                    <p class="text-[0.82rem] text-muted">{{ __('admin.common.icon_hint') }}</p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <x-form.field name="form.sort_order" type="number" min="0" inputmode="numeric" :label="__('admin.common.field_sort_order')" wire:model="form.sort_order" />
                    <p class="text-[0.82rem] text-muted">{{ __('admin.common.sort_order_hint') }}</p>
                </div>

                <x-admin.checkbox :label="__('admin.common.field_is_active')" wire:model="form.is_active" />
            </div>
        </x-card>

        <div class="flex flex-col-reverse gap-2 md:flex-row md:justify-end">
            <x-button :href="route('admin.categories.index')" variant="ghost">{{ __('admin.common.cancel') }}</x-button>
            <x-button type="submit" wire:loading.attr="disabled" wire:target="save">{{ __('admin.common.save') }}</x-button>
        </div>
    </form>
</div>
