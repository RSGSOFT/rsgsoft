@props(['label'])

<label class="flex min-h-12 cursor-pointer items-center gap-3 text-[0.94rem]">
    <input type="checkbox" {{ $attributes->class('size-5 shrink-0 accent-[var(--rsg-red)]') }}>
    {{ $label }}
</label>
