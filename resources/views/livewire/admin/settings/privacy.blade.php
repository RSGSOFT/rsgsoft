<div class="flex flex-col gap-6">
    <x-admin.page-header :title="__('admin.privacy.title')" />

    <p class="max-w-[70ch] text-muted">{{ __('admin.privacy.hint') }}</p>

    @include('livewire.admin.partials.form-errors')

    @if ($saved)
        <x-status-message type="success">{{ __('admin.common.saved') }}</x-status-message>
    @endif

    <form wire:submit="save" class="flex flex-col gap-4" novalidate>
        <x-card class="gap-4">
            <x-admin.locale-tabs :fields="[
                ['key' => 'privacy_policy', 'label' => __('admin.privacy.text'), 'type' => 'textarea', 'rows' => 20],
            ]" />
            <p class="text-[0.82rem] text-muted">{{ __('admin.privacy.text_hint', ['max' => number_format(\App\Livewire\Admin\Forms\PrivacyPolicyForm::TEXT_MAX, 0, '.', ' ')]) }}</p>
        </x-card>

        <x-card class="gap-4">
            <div class="grid gap-4 md:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <x-form.field name="form.privacy_updated_at" type="date" :label="__('admin.privacy.updated_at')" wire:model="form.privacy_updated_at" />
                    <p class="text-[0.82rem] text-muted">{{ __('admin.privacy.updated_at_hint') }}</p>
                </div>
            </div>
        </x-card>

        <div class="flex flex-col-reverse gap-2 md:flex-row md:justify-end">
            @if ($published)
                <x-button variant="ghost" :href="route('privacy', ['locale' => \App\Enums\Locale::default()->value])" target="_blank" rel="noopener">{{ __('admin.privacy.view_on_site') }}</x-button>
            @endif
            <x-button type="submit" wire:loading.attr="disabled" wire:target="save">{{ __('admin.common.save') }}</x-button>
        </div>
    </form>
</div>
