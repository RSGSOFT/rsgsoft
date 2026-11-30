@php
    $required = ' * '.__('admin.common.required');
    $checkboxGroups = [
        'deployment' => [__('admin.products.deployment'), \App\Enums\Deployment::cases()],
        'platforms' => [__('admin.products.platforms'), \App\Enums\Platform::cases()],
        'business_sizes' => [__('admin.products.business_sizes'), \App\Enums\BusinessSize::cases()],
    ];
@endphp

<x-card class="gap-4">
    <h2 class="text-[1.15rem]">{{ __('admin.products.section_basics') }}</h2>

    <div class="grid gap-4 md:grid-cols-2">
        <div class="flex flex-col gap-1.5">
            @if ($form->suggestSlug)
                <x-form.field name="form.name" :label="__('admin.common.field_name').$required" required
                              wire:model.live.debounce.400ms="form.name" autocomplete="off" />
            @else
                <x-form.field name="form.name" :label="__('admin.common.field_name').$required" required
                              wire:model="form.name" autocomplete="off" />
            @endif
            <p class="text-[0.82rem] text-muted">{{ __('admin.products.name_hint') }}</p>
        </div>
        @include('livewire.admin.partials.slug-field', ['prefix' => 'form', 'editing' => $product !== null])

        <x-form.field name="form.vendor_id" type="select" :label="__('admin.products.vendor').$required" wire:model="form.vendor_id" required>
            <option value="">—</option>
            @foreach ($vendors as $vendor)
                <option value="{{ $vendor->id }}">{{ $vendor->name }}{{ $vendor->is_active ? '' : ' ('.__('admin.common.inactive').')' }}</option>
            @endforeach
        </x-form.field>
        <div class="flex flex-col gap-1.5">
            <x-form.field name="form.category_id" type="select" :label="__('admin.products.category').$required" wire:model="form.category_id" required aria-describedby="product-category-hint">
                <option value="">—</option>
                @foreach ($categoryOptions as $option)
                    <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                @endforeach
            </x-form.field>
            <p id="product-category-hint" class="text-[0.82rem] text-muted">{{ __('admin.products.category_hint') }}</p>
        </div>

        <x-form.field name="form.status" type="select" :label="__('admin.products.status').$required" wire:model.live="form.status" required>
            @foreach (\App\Enums\ProductStatus::cases() as $case)
                <option value="{{ $case->value }}">{{ $case->label() }}</option>
            @endforeach
        </x-form.field>
        <div class="flex flex-col gap-1.5">
            <x-form.field name="form.published_at" type="datetime-local" :label="__('admin.products.published_at')" wire:model="form.published_at" aria-describedby="product-published-hint" />
            <p id="product-published-hint" class="text-[0.82rem] text-muted">{{ __('admin.products.published_at_hint') }}</p>
        </div>

        <div class="flex flex-col gap-1.5">
            <x-form.field name="form.sort_order" type="number" min="0" inputmode="numeric" :label="__('admin.common.field_sort_order')" wire:model="form.sort_order" />
            <p class="text-[0.82rem] text-muted">{{ __('admin.common.sort_order_hint') }}</p>
        </div>
        <div class="flex items-end">
            <x-admin.checkbox :label="__('admin.products.is_featured')" wire:model="form.is_featured" />
        </div>
    </div>
</x-card>

<x-card class="gap-4">
    <h2 class="text-[1.15rem]">{{ __('admin.products.section_texts') }}</h2>
    <p class="text-[0.82rem] text-muted">{{ __('admin.products.texts_hint') }}</p>
    <x-admin.locale-tabs :fields="[
        ['key' => 'tagline', 'label' => __('admin.products.tagline')],
        ['key' => 'description', 'label' => __('admin.common.field_description'), 'type' => 'textarea'],
    ]" />
</x-card>

<x-card class="gap-5">
    <h2 class="text-[1.15rem]">{{ __('admin.products.section_filters') }}</h2>

    @foreach ($checkboxGroups as $field => [$legend, $cases])
        <fieldset class="flex flex-col gap-1" data-checkbox-group="{{ $field }}">
            <legend class="text-[0.88rem] text-muted">{{ $legend }}</legend>
            <div class="grid grid-cols-1 gap-x-4 sm:grid-cols-2 md:grid-cols-3">
                @foreach ($cases as $case)
                    <x-admin.checkbox :label="$case->label()" wire:model="form.{{ $field }}" value="{{ $case->value }}" />
                @endforeach
            </div>
            @if ($errors->first('form.'.$field.'.*'))
                <p class="text-[0.88rem] text-red-text">{{ $errors->first('form.'.$field.'.*') }}</p>
            @endif
        </fieldset>
    @endforeach

    <fieldset class="flex flex-col gap-1" data-checkbox-group="ui_languages">
        <legend class="text-[0.88rem] text-muted">{{ __('admin.products.ui_languages') }}</legend>
        <div class="grid grid-cols-1 gap-x-4 sm:grid-cols-2 md:grid-cols-3">
            @foreach (\App\Enums\Locale::cases() as $locale)
                <x-admin.checkbox :label="$locale->label()" wire:model="form.ui_languages" value="{{ $locale->value }}" />
            @endforeach
        </div>
        @if ($errors->first('form.ui_languages.*'))
            <p class="text-[0.88rem] text-red-text">{{ $errors->first('form.ui_languages.*') }}</p>
        @endif
        <div class="flex flex-col gap-1.5 md:max-w-[28rem]">
            <x-form.field name="form.ui_languages_other" :label="__('admin.products.ui_languages_other')" wire:model="form.ui_languages_other"
                          class="font-mono" autocomplete="off" spellcheck="false" aria-describedby="product-ui-languages-hint" />
            <p id="product-ui-languages-hint" class="text-[0.82rem] text-muted">{{ __('admin.products.ui_languages_other_hint') }}</p>
        </div>
    </fieldset>
</x-card>

<x-card class="gap-4">
    <h2 class="text-[1.15rem]">{{ __('admin.products.section_links') }}</h2>
    <div class="grid gap-4 md:grid-cols-2">
        <x-form.field name="form.website_url" type="url" :label="__('admin.products.website_url')" wire:model="form.website_url" placeholder="https://" />
        <x-form.field name="form.video_url" type="url" :label="__('admin.products.video_url')" wire:model="form.video_url" placeholder="https://" />
    </div>
</x-card>
