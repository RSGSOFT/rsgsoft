{{-- One edition card of the plans repeater. Expects $index, $edition (form row), $count. --}}
@php
    $path = 'form.editions.'.$index;
    $required = ' * '.__('admin.common.required');
    $isFree = ($edition['license_type'] ?? '') === \App\Enums\LicenseType::Free->value;
    $isPriced = ! $isFree && ($edition['price_display'] ?? '') !== \App\Enums\EditionPriceDisplay::OnRequest->value;
    $rowHasErrors = collect($errors->keys())->contains(fn (string $key) => str_starts_with($key, $path.'.'));
    $leads = ! empty($edition['id']) ? (int) ($editionLeads[$edition['id']] ?? 0) : 0;
@endphp

{{-- wire:ignore.self keeps the open/closed state the admin chose across updates. --}}
<details wire:key="edition-{{ $edition['key'] ?? $index }}" wire:ignore.self @if (empty($edition['id']) || $rowHasErrors) open @endif
         class="group rounded-xl border bg-surface {{ $rowHasErrors ? 'border-red' : 'border-line' }}" data-edition-row="{{ $index }}">
    <summary class="flex min-h-12 cursor-pointer list-none flex-wrap items-center gap-x-3 gap-y-1 p-4 [&::-webkit-details-marker]:hidden">
        <span class="font-mono text-[0.78rem] text-muted" aria-hidden="true">{{ $index + 1 }}.</span>
        <span class="min-w-0 break-words font-semibold">{{ trim((string) ($edition['name'] ?? '')) !== '' ? $edition['name'] : __('admin.products.edition_new') }}</span>
        @if (! empty($edition['is_recommended']))
            <span class="tag text-red-text">{{ __('admin.products.recommended') }}</span>
        @endif
        <span class="font-mono text-[0.82rem] text-muted" data-edition-summary-price>{{ $editionPrices[$index]['text'] ?? '' }}</span>
        @if ($rowHasErrors)
            <span class="text-[0.82rem] text-red-text" data-edition-error>{{ __('admin.common.tab_has_error') }}</span>
        @endif
        <span class="ml-auto text-muted motion-safe:transition-transform group-open:rotate-180" aria-hidden="true">&#9662;</span>
    </summary>

    <div class="flex flex-col gap-4 border-t border-line p-4">
        <div class="grid gap-4 md:grid-cols-2">
            <x-form.field :name="$path.'.name'" :label="__('admin.products.edition_name').$required" wire:model.blur="{{ $path }}.name" autocomplete="off" required />
            <div class="flex flex-col gap-1.5">
                <x-form.field :name="$path.'.slug'" :label="__('admin.common.field_slug')" wire:model="{{ $path }}.slug" class="font-mono" autocomplete="off" spellcheck="false"
                              aria-describedby="edition-{{ $index }}-slug-hint" />
                <p id="edition-{{ $index }}-slug-hint" class="text-[0.82rem] text-muted">{{ __('admin.products.edition_slug_hint') }}</p>
            </div>

            <x-form.field :name="$path.'.license_type'" type="select" :label="__('admin.products.license_type').$required" wire:model.live="{{ $path }}.license_type" required>
                @foreach (\App\Enums\LicenseType::cases() as $case)
                    <option value="{{ $case->value }}">{{ $case->label() }}</option>
                @endforeach
            </x-form.field>

            @if ($isFree)
                <p class="self-end text-[0.88rem] text-muted md:pb-3" data-edition-free-note>{{ __('admin.products.free_note') }}</p>
            @else
                <x-form.field :name="$path.'.price_display'" type="select" :label="__('admin.products.price_display').$required" wire:model.live="{{ $path }}.price_display" required>
                    @foreach (\App\Enums\EditionPriceDisplay::cases() as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </x-form.field>
            @endif

            @if ($isPriced)
                <div class="flex flex-col gap-1.5">
                    <x-form.field :name="$path.'.price'" :label="__('admin.products.edition_price').$required" wire:model.live.debounce.500ms="{{ $path }}.price"
                                  inputmode="decimal" autocomplete="off" class="font-mono" aria-describedby="edition-{{ $index }}-price-hint" />
                    <p id="edition-{{ $index }}-price-hint" class="text-[0.82rem] text-muted">{{ __('admin.products.amount_hint') }}</p>
                </div>
                <x-form.field :name="$path.'.price_period'" type="select" :label="__('admin.products.price_period').$required" wire:model.live="{{ $path }}.price_period" required>
                    <option value="">—</option>
                    @foreach (\App\Enums\PricePeriod::cases() as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </x-form.field>
                <x-form.field :name="$path.'.currency'" type="select" :label="__('admin.products.currency').$required" wire:model.live="{{ $path }}.currency" required>
                    @foreach (\App\Enums\Currency::cases() as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </x-form.field>
            @endif
        </div>

        <x-admin.price-preview :preview="$editionPrices[$index] ?? ['text' => '', 'hint' => null]" data-edition-price-preview="{{ $index }}" />

        <fieldset class="flex flex-col gap-2">
            <legend class="text-[0.88rem] text-muted">{{ __('admin.products.limits') }}</legend>
            <div class="grid gap-4 md:grid-cols-3">
                @foreach (\App\Models\Edition::LIMIT_KEYS as $limit)
                    <x-form.field :name="$path.'.limits.'.$limit" type="number" min="1" inputmode="numeric" :label="__('admin.products.limit_'.$limit)" wire:model="{{ $path }}.limits.{{ $limit }}" />
                @endforeach
            </div>
            <p class="text-[0.82rem] text-muted">{{ __('admin.products.limits_hint') }}</p>
        </fieldset>

        <x-admin.checkbox :label="__('admin.products.is_recommended')" wire:model.live="{{ $path }}.is_recommended" />

        <x-admin.locale-tabs :prefix="$path" :fields="[
            ['key' => 'description', 'label' => __('admin.common.field_description'), 'type' => 'textarea'],
            ['key' => 'includes', 'label' => __('admin.products.edition_includes'), 'type' => 'textarea'],
        ]" />
        <p class="-mt-2 text-[0.82rem] text-muted">{{ __('admin.products.edition_includes_hint') }}</p>

        @if ($leads > 0)
            <p class="text-[0.88rem] text-red-text" data-edition-leads>{{ __('admin.products.edition_has_leads', ['count' => $leads]) }}</p>
        @endif

        <div class="grid grid-cols-3 gap-2 md:flex md:justify-end">
            <x-button variant="ghost" class="px-3" wire:click="moveEdition({{ $index }}, -1)" :disabled="$index === 0" aria-label="{{ __('admin.products.move_up') }}" data-edition-up>
                <span aria-hidden="true">&uarr;</span> <span class="hidden md:inline">{{ __('admin.products.move_up') }}</span>
            </x-button>
            <x-button variant="ghost" class="px-3" wire:click="moveEdition({{ $index }}, 1)" :disabled="$index === $count - 1" aria-label="{{ __('admin.products.move_down') }}" data-edition-down>
                <span aria-hidden="true">&darr;</span> <span class="hidden md:inline">{{ __('admin.products.move_down') }}</span>
            </x-button>
            <x-button variant="ghost" class="px-3 text-red-text hover:border-red" wire:click="removeEdition({{ $index }})" data-edition-remove>{{ __('admin.products.remove') }}</x-button>
        </div>
    </div>
</details>
