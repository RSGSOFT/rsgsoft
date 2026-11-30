{{-- Optional uz/ru/en note for a selected relation. Expects $prefix (e.g. "form.integrationNotes.5") and $notes. --}}
@php
    $noteFilled = collect($notes)->contains(fn ($text) => trim((string) $text) !== '');
    $noteHasErrors = collect($errors->keys())->contains(fn (string $key) => str_starts_with($key, $prefix.'.'));
@endphp

<details wire:ignore.self @if ($noteFilled || $noteHasErrors) open @endif class="mb-2 ml-8 rounded-[10px] border border-line" data-pivot-note="{{ $prefix }}">
    <summary class="flex min-h-12 cursor-pointer items-center px-3.5 text-[0.88rem] text-muted">{{ __('admin.products.note_optional') }}</summary>
    <div class="border-t border-line p-3.5">
        <x-admin.locale-tabs :prefix="$prefix" :fields="[
            ['key' => 'note', 'label' => __('admin.products.note')],
        ]" />
    </div>
</details>
