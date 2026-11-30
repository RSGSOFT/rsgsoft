@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'error' => null,
])

@php
    $id = $attributes->get('id', 'field-'.str_replace(['[', ']', '.'], '-', $name));
    $message = $error ?? $errors->first($name);
    $control = 'min-h-12 w-full rounded-[10px] border bg-surface px-3.5 text-ink placeholder:text-muted '
        .($message ? 'border-red' : 'border-line');
    $rows = $attributes->get('rows') ?? 5;
    $attrs = $attributes->except(['id', 'rows']);
@endphp

<div class="flex flex-col gap-1.5">
    <label for="{{ $id }}" class="text-[0.88rem] text-muted">{{ $label }}</label>

    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attrs->class([$control, 'py-3']) }} @if ($message) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>{{ old($name, $value) }}</textarea>
    @elseif ($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" {{ $attrs->class($control) }} @if ($message) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>{{ $slot }}</select>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $value) }}" {{ $attrs->class($control) }} @if ($message) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
    @endif

    @if ($message)
        <p id="{{ $id }}-error" class="text-[0.88rem] text-red-text">{{ $message }}</p>
    @endif
</div>
