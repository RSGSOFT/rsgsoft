<div>
    @if ($paginator->total() > 0)
        <nav aria-label="{{ __('admin.common.pagination') }}" class="flex flex-col items-center gap-3 md:flex-row md:justify-between" data-admin-pagination>
            <p class="text-[0.94rem] text-muted">
                {{ __('admin.common.results', ['from' => $paginator->firstItem(), 'to' => $paginator->lastItem(), 'total' => $paginator->total()]) }}
            </p>

            @if ($paginator->hasPages())
                <div class="grid w-full grid-cols-[1fr_auto_1fr] items-center gap-2 md:w-auto">
                    <x-button variant="ghost" class="px-4" wire:click="previousPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled" :disabled="$paginator->onFirstPage()">
                        <span aria-hidden="true">&larr;</span> {{ __('admin.common.previous') }}
                    </x-button>
                    <span class="px-2 text-center font-mono text-[0.82rem] text-muted">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
                    <x-button variant="ghost" class="px-4" wire:click="nextPage('{{ $paginator->getPageName() }}')" wire:loading.attr="disabled" :disabled="! $paginator->hasMorePages()">
                        {{ __('admin.common.next') }} <span aria-hidden="true">&rarr;</span>
                    </x-button>
                </div>
            @endif
        </nav>
    @endif
</div>
