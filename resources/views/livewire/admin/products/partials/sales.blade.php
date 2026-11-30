@php
    $required = ' * '.__('admin.common.required');
@endphp

<x-card class="gap-4" data-product-sales>
    <h2 class="text-[1.15rem]">{{ __('admin.products.section_sales') }}</h2>
    <p class="text-[0.82rem] text-muted">{{ __('admin.products.sales_hint') }}</p>

    <div class="grid gap-4 md:grid-cols-2">
        <x-form.field name="form.sales_model" type="select" :label="__('admin.products.sales_model').$required" wire:model.live="form.sales_model" required>
            @foreach (\App\Enums\SalesModel::cases() as $case)
                <option value="{{ $case->value }}">{{ $case->label() }}</option>
            @endforeach
        </x-form.field>

        @if ($form->sales_model === \App\Enums\SalesModel::Referral->value)
            <div class="flex flex-col gap-1.5 md:col-span-2" data-referral-url>
                <x-form.field name="form.referral_url" type="url" :label="__('admin.products.referral_url').$required" wire:model="form.referral_url"
                              placeholder="https://" maxlength="{{ \App\Livewire\Admin\Forms\ProductForm::REFERRAL_URL_MAX }}" required
                              autocomplete="off" spellcheck="false" class="font-mono" aria-describedby="product-referral-hint" />
                <p id="product-referral-hint" class="text-[0.82rem] text-muted">{{ __('admin.products.referral_url_hint') }}</p>
            </div>

            @if ($product)
                <div class="flex flex-col gap-1.5 md:col-span-2" data-referral-clicks>
                    <p class="text-[0.88rem] font-medium">{{ __('admin.products.referral_clicks') }}</p>
                    <p class="font-mono tabular-nums">{{ number_format((int) $product->referral_clicks, 0, '.', ' ') }}</p>
                    <p class="text-[0.82rem] text-muted">{{ __('admin.products.referral_clicks_hint') }}</p>
                </div>
            @endif
        @endif

        @if ($form->sales_model === \App\Enums\SalesModel::RevenueShare->value)
            <div class="flex flex-col gap-1.5" data-revenue-share>
                <x-form.field name="form.revenue_share_percent" :label="__('admin.products.revenue_share_percent')" wire:model="form.revenue_share_percent"
                              inputmode="decimal" autocomplete="off" class="font-mono" aria-describedby="product-share-hint" />
                <p id="product-share-hint" class="text-[0.82rem] text-muted">
                    <span class="font-semibold text-red-text" data-internal-note>{{ __('admin.products.internal_note') }}</span>
                    {{ __('admin.products.revenue_share_hint') }}
                </p>
            </div>
        @endif
    </div>
</x-card>

<x-card class="gap-4" data-product-commercial-notes>
    <div class="flex flex-col gap-1.5">
        <x-form.field name="form.commercial_notes" type="textarea" :label="__('admin.products.commercial_notes')" wire:model="form.commercial_notes"
                      maxlength="{{ \App\Livewire\Admin\Forms\ProductForm::COMMERCIAL_NOTES_MAX }}" aria-describedby="product-notes-hint" />
        <p id="product-notes-hint" class="text-[0.82rem] text-muted">
            <span class="font-semibold text-red-text" data-internal-note>{{ __('admin.products.internal_note') }}</span>
            {{ __('admin.products.commercial_notes_hint', ['max' => \App\Livewire\Admin\Forms\ProductForm::COMMERCIAL_NOTES_MAX]) }}
        </p>
    </div>
</x-card>
