<div class="flex flex-col gap-6">
    <x-admin.page-header :title="$integration ? __('admin.integrations.edit_title', ['name' => $integration->name]) : __('admin.integrations.create_title')"
                         :back-href="route('admin.integrations.index')" />

    @include('livewire.admin.partials.form-errors')

    <form wire:submit="save" class="flex flex-col gap-4" novalidate>
        <x-card class="gap-4">
            <div class="grid gap-4 md:grid-cols-2">
                @if ($form->suggestSlug)
                    <x-form.field name="form.name" :label="__('admin.common.field_name').' * '.__('admin.common.required')" required
                                  wire:model.live.debounce.400ms="form.name" autocomplete="off" />
                @else
                    <x-form.field name="form.name" :label="__('admin.common.field_name').' * '.__('admin.common.required')" required
                                  wire:model="form.name" autocomplete="off" />
                @endif
                @include('livewire.admin.partials.slug-field', ['prefix' => 'form', 'editing' => $integration !== null])

                <x-form.field name="form.type" type="select" :label="__('admin.integrations.type').' * '.__('admin.common.required')" wire:model="form.type" required>
                    <option value="">—</option>
                    @foreach (\App\Enums\IntegrationType::cases() as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </x-form.field>
            </div>
        </x-card>

        <div class="flex flex-col-reverse gap-2 md:flex-row md:justify-end">
            <x-button :href="route('admin.integrations.index')" variant="ghost">{{ __('admin.common.cancel') }}</x-button>
            <x-button type="submit" wire:loading.attr="disabled" wire:target="save">{{ __('admin.common.save') }}</x-button>
        </div>
    </form>
</div>
