<div class="flex flex-col gap-6">
    <x-admin.page-header :title="$vendor ? __('admin.vendors.edit_title', ['name' => $vendor->name]) : __('admin.vendors.create_title')"
                         :back-href="route('admin.vendors.index')" />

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
                @include('livewire.admin.partials.slug-field', ['prefix' => 'form', 'editing' => $vendor !== null])

                <div class="flex flex-col gap-1.5">
                    <x-form.field name="form.country" :label="__('admin.vendors.country').' * '.__('admin.common.required')" required
                                  wire:model="form.country" maxlength="2" autocomplete="off" class="font-mono uppercase" aria-describedby="vendor-country-hint" />
                    <p id="vendor-country-hint" class="text-[0.82rem] text-muted">{{ __('admin.vendors.country_hint') }}</p>
                </div>
                <x-form.field name="form.website_url" type="url" :label="__('admin.vendors.website_url')" wire:model="form.website_url" placeholder="https://" />

                <x-form.field name="form.market" type="select" :label="__('admin.vendors.market').' * '.__('admin.common.required')" wire:model="form.market" required>
                    <option value="">—</option>
                    @foreach (\App\Enums\Market::cases() as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </x-form.field>
                <x-form.field name="form.partner_level" type="select" :label="__('admin.vendors.partner_level').' * '.__('admin.common.required')" wire:model="form.partner_level" required>
                    <option value="">—</option>
                    @foreach (\App\Enums\PartnerLevel::cases() as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </x-form.field>

                <div class="flex flex-col gap-1.5">
                    <x-form.field name="form.sort_order" type="number" min="0" inputmode="numeric" :label="__('admin.common.field_sort_order')" wire:model="form.sort_order" />
                    <p class="text-[0.82rem] text-muted">{{ __('admin.common.sort_order_hint') }}</p>
                </div>
                <div class="flex items-end">
                    <x-admin.checkbox :label="__('admin.common.field_is_active')" wire:model="form.is_active" />
                </div>
            </div>
        </x-card>

        <x-card class="gap-4">
            <h2 class="text-[1.15rem]">{{ __('admin.common.field_description') }}</h2>
            <x-admin.locale-tabs :fields="[
                ['key' => 'description', 'label' => __('admin.common.field_description'), 'type' => 'textarea'],
            ]" />
        </x-card>

        <x-card class="gap-4">
            <h2 class="text-[1.15rem]">{{ __('admin.vendors.logo') }}</h2>

            <div class="flex flex-col gap-4 md:flex-row md:items-start">
                @if ($form->logoUpload && $form->logoUpload->isPreviewable())
                    <figure class="flex flex-col gap-1.5">
                        <img src="{{ $form->logoUpload->temporaryUrl() }}" alt="" class="size-24 rounded-[10px] border border-line bg-surface object-contain" data-logo-preview>
                        <figcaption class="text-[0.82rem] text-muted">{{ __('admin.vendors.new_logo') }}</figcaption>
                    </figure>
                @elseif ($vendor?->logo && ! $form->removeLogo)
                    <figure class="flex flex-col gap-1.5">
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($vendor->logo) }}" alt="" class="size-24 rounded-[10px] border border-line bg-surface object-contain" data-current-logo>
                        <figcaption class="text-[0.82rem] text-muted">{{ __('admin.vendors.current_logo') }}</figcaption>
                    </figure>
                @else
                    <p class="text-muted">{{ $form->removeLogo ? __('admin.vendors.logo_will_be_removed') : __('admin.vendors.no_logo') }}</p>
                @endif

                <div class="flex min-w-0 flex-1 flex-col gap-3">
                    <div class="flex flex-col gap-1.5">
                        <label for="vendor-logo" class="text-[0.88rem] text-muted">{{ __('admin.vendors.logo') }}</label>
                        <input id="vendor-logo" type="file" wire:model="form.logoUpload" accept="image/png,image/jpeg,image/webp"
                               @error('form.logoUpload') aria-invalid="true" aria-describedby="vendor-logo-error" @enderror
                               class="min-h-12 w-full rounded-[10px] border border-line bg-surface px-3.5 py-2.5 text-ink file:mr-3 file:rounded-md file:border-0 file:bg-red-soft file:px-3 file:py-1.5 file:text-red-text">
                        <p class="text-[0.82rem] text-muted">{{ __('admin.vendors.logo_hint') }}</p>
                        @error('form.logoUpload')
                            <p id="vendor-logo-error" class="text-[0.88rem] text-red-text">{{ $message }}</p>
                        @enderror
                    </div>
                    @if (($vendor?->logo && ! $form->removeLogo) || $form->logoUpload)
                        <x-button variant="ghost" class="self-start" wire:click="removeLogo" data-remove-logo>{{ __('admin.vendors.remove_logo') }}</x-button>
                    @endif
                </div>
            </div>
        </x-card>

        <div class="flex flex-col-reverse gap-2 md:flex-row md:justify-end">
            <x-button :href="route('admin.vendors.index')" variant="ghost">{{ __('admin.common.cancel') }}</x-button>
            <x-button type="submit" wire:loading.attr="disabled" wire:target="save,form.logoUpload">{{ __('admin.common.save') }}</x-button>
        </div>
    </form>
</div>
