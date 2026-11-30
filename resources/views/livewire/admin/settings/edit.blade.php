<div class="flex flex-col gap-6">
    <x-admin.page-header :title="__('admin.settings.title')" />

    <p class="max-w-[70ch] text-muted">{{ __('admin.settings.hint') }}</p>

    @include('livewire.admin.partials.form-errors')

    @if ($saved)
        <x-status-message type="success">{{ __('admin.common.saved') }}</x-status-message>
    @endif

    <form wire:submit="save" class="flex flex-col gap-4" novalidate>
        <x-card class="gap-4">
            <div class="grid gap-4 md:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <x-form.field name="form.phone" type="tel" inputmode="tel" :label="__('admin.settings.phone')" wire:model="form.phone" autocomplete="off" />
                    <p class="text-[0.82rem] text-muted">{{ __('admin.settings.phone_hint') }}</p>
                </div>
                <x-form.field name="form.email" type="email" inputmode="email" :label="__('admin.settings.email')" wire:model="form.email" autocomplete="off" />
                <div class="flex flex-col gap-1.5">
                    <x-form.field name="form.telegram" :label="__('admin.settings.telegram')" wire:model="form.telegram" autocomplete="off" />
                    <p class="text-[0.82rem] text-muted">{{ __('admin.settings.telegram_hint') }}</p>
                </div>
            </div>
        </x-card>

        <x-card class="gap-4">
            <x-admin.locale-tabs :fields="[
                ['key' => 'address', 'label' => __('admin.settings.address')],
                ['key' => 'working_hours', 'label' => __('admin.settings.working_hours')],
                ['key' => 'response_time', 'label' => __('admin.settings.response_time')],
                ['key' => 'requisites', 'label' => __('admin.settings.requisites'), 'type' => 'textarea'],
            ]" />
            <p class="text-[0.82rem] text-muted">{{ __('admin.settings.response_hint') }}</p>
        </x-card>

        <div class="flex flex-col-reverse gap-2 md:flex-row md:justify-end">
            <x-button type="submit" wire:loading.attr="disabled" wire:target="save">{{ __('admin.common.save') }}</x-button>
        </div>
    </form>
</div>
