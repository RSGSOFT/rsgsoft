@php
    $required = ' * '.__('admin.common.required');
@endphp

<x-card class="gap-4" data-product-price>
    <h2 class="text-[1.15rem]">{{ __('admin.products.product_price') }}</h2>
    <p class="text-[0.82rem] text-muted">{{ __('admin.products.product_price_hint') }}</p>

    <div class="grid gap-4 md:grid-cols-2">
        <x-form.field name="form.price_display" type="select" :label="__('admin.products.price_display').$required" wire:model.live="form.price_display" required>
            @foreach (\App\Enums\ProductPriceDisplay::cases() as $case)
                <option value="{{ $case->value }}">{{ $case->label() }}</option>
            @endforeach
        </x-form.field>
        <x-form.field name="form.currency" type="select" :label="__('admin.products.currency').$required" wire:model.live="form.currency" required>
            @foreach (\App\Enums\Currency::cases() as $case)
                <option value="{{ $case->value }}">{{ $case->label() }}</option>
            @endforeach
        </x-form.field>

        @if ($form->price_display === \App\Enums\ProductPriceDisplay::FromPrice->value)
            <div class="flex flex-col gap-1.5">
                <x-form.field name="form.price_from" :label="__('admin.products.price_from').$required" wire:model.live.debounce.500ms="form.price_from"
                              inputmode="decimal" autocomplete="off" class="font-mono" aria-describedby="product-price-hint" />
                <p id="product-price-hint" class="text-[0.82rem] text-muted">{{ __('admin.products.amount_hint') }}</p>
            </div>
            <x-form.field name="form.price_period" type="select" :label="__('admin.products.price_period').$required" wire:model.live="form.price_period" required>
                <option value="">—</option>
                @foreach (\App\Enums\PricePeriod::cases() as $case)
                    <option value="{{ $case->value }}">{{ $case->label() }}</option>
                @endforeach
            </x-form.field>
        @endif
    </div>

    <x-admin.price-preview :preview="$productPrice" data-product-price-preview />
</x-card>

<section class="flex flex-col gap-4" aria-labelledby="editions-heading" data-editions>
    <div class="flex flex-col gap-1">
        <h2 id="editions-heading" class="text-[1.4rem]">{{ __('admin.products.editions') }}</h2>
        <p class="max-w-[62ch] text-muted">{{ __('admin.products.editions_hint') }}</p>
    </div>

    @if ($errors->first('form.editions'))
        <p class="text-[0.88rem] text-red-text">{{ $errors->first('form.editions') }}</p>
    @endif

    @forelse ($form->editions as $index => $edition)
        @include('livewire.admin.products.partials.edition', ['index' => $index, 'edition' => $edition, 'count' => count($form->editions)])
    @empty
        <x-card data-no-editions><p class="text-muted">{{ __('admin.products.no_editions') }}</p></x-card>
    @endforelse

    <x-button variant="ghost" wire:click="addEdition" class="w-full md:w-auto md:self-start" data-add-edition>
        <span aria-hidden="true">+</span> {{ __('admin.products.add_edition') }}
    </x-button>
</section>
