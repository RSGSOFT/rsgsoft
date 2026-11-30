{{-- Expects $prefix (form property name) and $editing (bool). --}}
<div class="flex flex-col gap-1.5">
    <x-form.field :name="$prefix.'.slug'" :label="__('admin.common.field_slug').' * '.__('admin.common.required')" wire:model.live.blur="{{ $prefix }}.slug"
                  class="font-mono" autocomplete="off" spellcheck="false" aria-describedby="{{ $prefix }}-slug-hint" required />
    <p id="{{ $prefix }}-slug-hint" class="text-[0.82rem] text-muted">{{ $editing ? __('admin.common.slug_hint_edit') : __('admin.common.slug_hint') }}</p>
</div>
