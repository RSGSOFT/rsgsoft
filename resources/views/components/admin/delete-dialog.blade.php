@props(['label' => null, 'confirm' => 'deleteConfirmed', 'cancel' => 'cancelDelete', 'text' => null])

{{-- Second step of a delete: shown while the component has a record waiting for confirmation. The slot holds optional warnings. --}}
@if ($label !== null)
    <div class="fixed inset-0 z-50 flex items-end justify-center bg-ink/40 p-4 md:items-center" wire:key="delete-dialog-{{ $confirm }}"
         x-data x-on:keydown.escape.window="$wire.{{ $cancel }}()">
        <div role="alertdialog" aria-modal="true" aria-labelledby="delete-dialog-title" aria-describedby="delete-dialog-text"
             class="flex w-full max-w-[460px] flex-col gap-4 rounded-xl border border-line bg-surface p-5" data-delete-dialog
             x-init="$nextTick(() => $refs.cancel.focus())">
            <h2 id="delete-dialog-title" class="text-[1.3rem]">{{ __('admin.common.confirm_delete_title') }}</h2>
            <p id="delete-dialog-text" class="break-words text-muted">{{ $text ?? __('admin.common.confirm_delete_text', ['name' => $label]) }}</p>
            {{ $slot }}
            <div class="flex flex-col-reverse gap-2 md:flex-row md:justify-end">
                <x-button variant="ghost" wire:click="{{ $cancel }}" x-ref="cancel">{{ __('admin.common.cancel') }}</x-button>
                <x-button wire:click="{{ $confirm }}" data-confirm-delete>{{ __('admin.common.confirm_delete') }}</x-button>
            </div>
        </div>
    </div>
@endif
