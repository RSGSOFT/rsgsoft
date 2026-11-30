<div class="flex flex-col gap-6">
    <x-admin.page-header :title="$hardwareType ? __('admin.hardware_types.edit_title', ['name' => $hardwareType->name]) : __('admin.hardware_types.create_title')"
                         :back-href="route('admin.hardware-types.index')" />

    @include('livewire.admin.partials.form-errors')

    <form wire:submit="save" class="flex flex-col gap-4" novalidate>
        <x-card class="gap-4">
            <x-admin.locale-tabs :fields="[
                ['key' => 'name', 'label' => __('admin.common.field_name'), 'required' => true, 'live' => $form->suggestSlug],
            ]" />
        </x-card>

        <x-card class="gap-4">
            <div class="grid gap-4 md:grid-cols-2">
                @include('livewire.admin.partials.slug-field', ['prefix' => 'form', 'editing' => $hardwareType !== null])
            </div>
        </x-card>

        <div class="flex flex-col-reverse gap-2 md:flex-row md:justify-end">
            <x-button :href="route('admin.hardware-types.index')" variant="ghost">{{ __('admin.common.cancel') }}</x-button>
            <x-button type="submit" wire:loading.attr="disabled" wire:target="save">{{ __('admin.common.save') }}</x-button>
        </div>
    </form>
</div>
