@props(['group'])

{{-- One filter group: native <details>, a fieldset with an sr-only legend, one checkbox per option. Opens server-side. --}}
@php
    $title = __('catalog.filter.'.$group['key']);
@endphp
<details @if ($group['open']) open @endif class="border-b border-line">
    <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 font-semibold">
        <span>{{ $title }}</span>
        <span class="flex items-center gap-2">
            @if ($group['selected_count'] > 0)
                <span class="font-mono text-[0.75rem] font-medium text-red-text">{{ $group['selected_count'] }}</span>
            @endif
            <x-icon name="chevron" class="chevron size-4 motion-safe:transition-transform motion-safe:duration-150" />
        </span>
    </summary>
    <fieldset class="min-w-0 pb-2">
        <legend class="sr-only">{{ $title }}</legend>
        <div @class(['max-h-64 overflow-y-auto' => count($group['options']) > 8])>
            @foreach ($group['options'] as $option)
                <label class="flex min-h-12 cursor-pointer items-center gap-3 hover:text-red-text">
                    <input type="checkbox" class="check" name="{{ $group['key'] }}[]" value="{{ $option['value'] }}" @checked($option['selected'])>
                    <span class="min-w-0 [overflow-wrap:anywhere]">{{ $option['label'] }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>
</details>
