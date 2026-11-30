<div class="flex flex-col gap-6">
    <x-admin.page-header :title="$industry ? __('admin.industries.edit_title', ['name' => $industry->name]) : __('admin.industries.create_title')"
                         :back-href="route('admin.industries.index')" />

    @include('livewire.admin.partials.form-errors')

    <form wire:submit="save" class="flex flex-col gap-4" novalidate>
        <x-card class="gap-4">
            <x-admin.locale-tabs :fields="[
                ['key' => 'name', 'label' => __('admin.common.field_name'), 'required' => true, 'live' => $form->suggestSlug],
            ]" />
        </x-card>

        <x-card class="gap-4">
            <div class="grid gap-4 md:grid-cols-2">
                @include('livewire.admin.partials.slug-field', ['prefix' => 'form', 'editing' => $industry !== null])

                <div class="flex flex-col gap-1.5">
                    <x-form.field name="form.icon" :label="__('admin.common.field_icon')" wire:model="form.icon" autocomplete="off" />
                    <p class="text-[0.82rem] text-muted">{{ __('admin.common.icon_hint') }}</p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <x-form.field name="form.sort_order" type="number" min="0" inputmode="numeric" :label="__('admin.common.field_sort_order')" wire:model="form.sort_order" />
                    <p class="text-[0.82rem] text-muted">{{ __('admin.common.sort_order_hint') }}</p>
                </div>
            </div>
        </x-card>

        <div class="flex flex-col-reverse gap-2 md:flex-row md:justify-end">
            <x-button :href="route('admin.industries.index')" variant="ghost">{{ __('admin.common.cancel') }}</x-button>
            <x-button type="submit" wire:loading.attr="disabled" wire:target="save">{{ __('admin.common.save') }}</x-button>
        </div>
    </form>
</div>
