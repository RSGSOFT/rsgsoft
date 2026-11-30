@php
    $errorKeys = $errors->keys();
    $tabHasError = [];

    foreach ($tabs as $key => $tab) {
        $tabHasError[$key] = collect($errorKeys)->contains(
            fn (string $error) => collect($tab['fields'])->contains(fn (string $field) => $error === 'form.'.$field || str_starts_with($error, 'form.'.$field.'.'))
        );
    }

    $firstTabWithError = array_search(true, $tabHasError, true) ?: 'main';
@endphp

<div class="flex flex-col gap-6">
    <x-admin.page-header :title="$product ? __('admin.products.edit_title', ['name' => $product->name]) : __('admin.products.create_title')"
                         :back-href="route('admin.products.index')" />

    @include('livewire.admin.partials.form-errors')

    <form wire:submit="save" class="flex flex-col gap-4" novalidate
          x-data="{ tab: @js($firstTabWithError) }"
          x-on:product-form-invalid.window="tab = $event.detail.tab">
        <div role="tablist" aria-label="{{ __('admin.products.tabs_label') }}" class="flex flex-wrap gap-x-1 border-b border-line" data-product-tabs>
            @foreach ($tabs as $key => $tab)
                <button type="button" role="tab" id="product-tab-{{ $key }}" aria-controls="product-panel-{{ $key }}"
                        x-on:click="tab = @js($key)"
                        x-bind:aria-selected="(tab === @js($key)).toString()"
                        x-bind:class="tab === @js($key) ? 'border-red text-ink' : 'border-transparent'"
                        @class([
                            '-mb-px inline-flex min-h-12 cursor-pointer items-center gap-2 border-b-2 px-3 text-[0.94rem] font-semibold md:px-4',
                            'text-red-text' => $tabHasError[$key],
                            'text-muted' => ! $tabHasError[$key],
                        ])
                        data-product-tab="{{ $key }}" @if ($tabHasError[$key]) data-tab-error @endif>
                    {{ $tab['label'] }}
                    @if ($tabHasError[$key])
                        <span class="size-2 rounded-full bg-red" aria-hidden="true"></span>
                        <span class="sr-only">({{ __('admin.common.tab_has_error') }})</span>
                    @endif
                </button>
            @endforeach
        </div>

        <div role="tabpanel" id="product-panel-main" aria-labelledby="product-tab-main" x-show="tab === 'main'" class="flex flex-col gap-4" data-product-panel="main">
            @include('livewire.admin.products.partials.main')
        </div>

        <div role="tabpanel" id="product-panel-pricing" aria-labelledby="product-tab-pricing" x-show="tab === 'pricing'" class="flex flex-col gap-4" data-product-panel="pricing">
            @include('livewire.admin.products.partials.pricing')
        </div>

        <div role="tabpanel" id="product-panel-sales" aria-labelledby="product-tab-sales" x-show="tab === 'sales'" class="flex flex-col gap-4" data-product-panel="sales">
            @include('livewire.admin.products.partials.sales')
        </div>

        <div role="tabpanel" id="product-panel-features" aria-labelledby="product-tab-features" x-show="tab === 'features'" class="flex flex-col gap-4" data-product-panel="features">
            @include('livewire.admin.products.partials.features')
        </div>

        <div role="tabpanel" id="product-panel-relations" aria-labelledby="product-tab-relations" x-show="tab === 'relations'" class="flex flex-col gap-4" data-product-panel="relations">
            @include('livewire.admin.products.partials.relations')
        </div>

        <div role="tabpanel" id="product-panel-media" aria-labelledby="product-tab-media" x-show="tab === 'media'" class="flex flex-col gap-4" data-product-panel="media">
            @include('livewire.admin.products.partials.media')
        </div>

        <div role="tabpanel" id="product-panel-seo" aria-labelledby="product-tab-seo" x-show="tab === 'seo'" class="flex flex-col gap-4" data-product-panel="seo">
            @include('livewire.admin.products.partials.seo')
        </div>

        <div class="sticky bottom-0 z-10 -mx-4 flex flex-col-reverse gap-2 border-t border-line bg-bg px-4 py-3 md:flex-row md:justify-end">
            <x-button :href="route('admin.products.index')" variant="ghost">{{ __('admin.common.cancel') }}</x-button>
            <x-button type="submit" wire:loading.attr="disabled" wire:target="save,form.newImages,form.brochureUpload">{{ __('admin.common.save') }}</x-button>
        </div>
    </form>
</div>
