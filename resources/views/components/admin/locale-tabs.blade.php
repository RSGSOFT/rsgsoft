@props([
    'fields',
    'prefix' => 'form',
])

{{--
    uz / ru / en tabs for the translatable fields of one form object.
    $fields: list of ['key' => 'name', 'label' => '...', 'type' => 'text'|'textarea', 'required' => bool, 'live' => bool, 'rows' => int].
    "required" applies to uz only; "live" syncs the uz/en inputs while typing (slug suggestion on create).
    A tab with a validation error in any of its fields gets a red mark.
--}}
@php
    $locales = \App\Enums\Locale::values();
    $uid = 'locale-tabs-'.str_replace('.', '-', $prefix);
    $tabHasError = [];

    foreach ($locales as $locale) {
        $tabHasError[$locale] = collect($fields)->contains(fn (array $field) => $errors->has($prefix.'.'.$field['key'].'.'.$locale));
    }
@endphp

<div x-data="{ tab: @js($locales[0]) }" class="flex flex-col gap-4" data-locale-tabs="{{ $prefix }}">
    <div role="tablist" aria-label="{{ __('admin.common.translations') }}" class="flex gap-1 overflow-x-auto border-b border-line">
        @foreach ($locales as $locale)
            <button type="button" role="tab" id="{{ $uid }}-tab-{{ $locale }}" aria-controls="{{ $uid }}-panel-{{ $locale }}"
                    x-on:click="tab = @js($locale)"
                    x-bind:aria-selected="(tab === @js($locale)).toString()"
                    x-bind:class="tab === @js($locale) ? 'border-red text-ink' : 'border-transparent'"
                    @class([
                        '-mb-px inline-flex min-h-12 shrink-0 cursor-pointer items-center gap-2 border-b-2 px-4 font-mono text-[0.82rem] font-medium uppercase tracking-[0.08em]',
                        'text-red-text' => $tabHasError[$locale],
                        'text-muted' => ! $tabHasError[$locale],
                    ])
                    data-locale-tab="{{ $locale }}" @if ($tabHasError[$locale]) data-tab-error @endif>
                {{ strtoupper($locale) }}
                @if ($tabHasError[$locale])
                    <span class="size-2 rounded-full bg-red" aria-hidden="true"></span>
                    <span class="sr-only">({{ __('admin.common.tab_has_error') }})</span>
                @endif
            </button>
        @endforeach
    </div>

    @foreach ($locales as $locale)
        <div role="tabpanel" id="{{ $uid }}-panel-{{ $locale }}" aria-labelledby="{{ $uid }}-tab-{{ $locale }}"
             x-show="tab === @js($locale)" class="flex flex-col gap-4">
            @foreach ($fields as $field)
                @php
                    $path = $prefix.'.'.$field['key'].'.'.$locale;
                    $required = ($field['required'] ?? false) && $locale === $locales[0];
                    $label = $field['label'].' ('.strtoupper($locale).')'.($required ? ' * '.__('admin.common.required') : '');
                    $live = ($field['live'] ?? false) && in_array($locale, ['uz', 'en'], true);
                @endphp
                @if ($live)
                    <x-form.field :name="$path" :label="$label" :type="$field['type'] ?? 'text'" wire:model.live.debounce.400ms="{{ $path }}" :required="$required" />
                @else
                    <x-form.field :name="$path" :label="$label" :type="$field['type'] ?? 'text'" wire:model="{{ $path }}" :required="$required" :rows="$field['rows'] ?? null" />
                @endif
            @endforeach
        </div>
    @endforeach
</div>
