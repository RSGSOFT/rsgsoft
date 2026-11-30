@props(['editHref' => null, 'deleteId' => null, 'deleteAction' => 'confirmDelete', 'editAction' => null])

<div class="grid grid-cols-2 gap-2 lg:flex lg:justify-end">
    @if ($editHref)
        <x-button :href="$editHref" variant="ghost" class="px-4" data-edit-link>{{ __('admin.common.edit') }}</x-button>
    @elseif ($editAction)
        <x-button variant="ghost" class="px-4" wire:click="{{ $editAction }}" data-edit-button>{{ __('admin.common.edit') }}</x-button>
    @endif
    @if ($deleteId !== null)
        <x-button variant="ghost" class="px-4 text-red-text hover:border-red" wire:click="{{ $deleteAction }}({{ (int) $deleteId }})" data-delete-button>{{ __('admin.common.delete') }}</x-button>
    @endif
</div>
