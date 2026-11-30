{{-- Industries, integrations and hardware types. Integrations and hardware types can carry a note per product. --}}
<x-card class="gap-4" data-relation="industries">
    <h2 class="text-[1.15rem]">{{ __('admin.products.industries') }}</h2>
    @if ($industries->isEmpty())
        <p class="text-muted">{{ __('admin.products.no_options') }}</p>
    @else
        <fieldset class="flex flex-col gap-1">
            <legend class="sr-only">{{ __('admin.products.industries') }}</legend>
            <div class="grid grid-cols-1 gap-x-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($industries as $industry)
                    <x-admin.checkbox :label="$industry->name" wire:model="form.industryIds" value="{{ $industry->id }}" wire:key="industry-{{ $industry->id }}" />
                @endforeach
            </div>
        </fieldset>
    @endif
    @if ($errors->first('form.industryIds.*'))
        <p class="text-[0.88rem] text-red-text">{{ $errors->first('form.industryIds.*') }}</p>
    @endif
</x-card>

<x-card class="gap-4" data-relation="integrations">
    <h2 class="text-[1.15rem]">{{ __('admin.products.integrations') }}</h2>
    <p class="text-[0.82rem] text-muted">{{ __('admin.products.notes_hint') }}</p>

    @if ($integrationsByType->isEmpty())
        <p class="text-muted">{{ __('admin.products.no_options') }}</p>
    @endif

    @foreach ($integrationTypes as $type)
        @continue(! $integrationsByType->has($type->value))
        <fieldset class="flex flex-col gap-1">
            <legend class="tag">{{ $type->label() }}</legend>
            <ul role="list" class="flex flex-col">
                @foreach ($integrationsByType[$type->value] as $integration)
                    @php($selected = in_array((string) $integration->id, array_map('strval', $form->integrationIds), true))
                    <li class="flex flex-col gap-1" wire:key="integration-{{ $integration->id }}">
                        <x-admin.checkbox :label="$integration->name" wire:model.live="form.integrationIds" value="{{ $integration->id }}" />
                        @if ($selected)
                            @include('livewire.admin.products.partials.pivot-note', ['prefix' => 'form.integrationNotes.'.$integration->id, 'notes' => $form->integrationNotes[$integration->id]['note'] ?? []])
                        @endif
                    </li>
                @endforeach
            </ul>
        </fieldset>
    @endforeach
    @if ($errors->first('form.integrationIds.*'))
        <p class="text-[0.88rem] text-red-text">{{ $errors->first('form.integrationIds.*') }}</p>
    @endif
</x-card>

<x-card class="gap-4" data-relation="hardware_types">
    <h2 class="text-[1.15rem]">{{ __('admin.products.hardware_types') }}</h2>
    <p class="text-[0.82rem] text-muted">{{ __('admin.products.hardware_notes_hint') }}</p>

    @if ($hardwareTypes->isEmpty())
        <p class="text-muted">{{ __('admin.products.no_options') }}</p>
    @else
        <ul role="list" class="flex flex-col">
            @foreach ($hardwareTypes as $hardwareType)
                @php($selected = in_array((string) $hardwareType->id, array_map('strval', $form->hardwareTypeIds), true))
                <li class="flex flex-col gap-1" wire:key="hardware-type-{{ $hardwareType->id }}">
                    <x-admin.checkbox :label="$hardwareType->name" wire:model.live="form.hardwareTypeIds" value="{{ $hardwareType->id }}" />
                    @if ($selected)
                        @include('livewire.admin.products.partials.pivot-note', ['prefix' => 'form.hardwareNotes.'.$hardwareType->id, 'notes' => $form->hardwareNotes[$hardwareType->id]['note'] ?? []])
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
    @if ($errors->first('form.hardwareTypeIds.*'))
        <p class="text-[0.88rem] text-red-text">{{ $errors->first('form.hardwareTypeIds.*') }}</p>
    @endif
</x-card>
