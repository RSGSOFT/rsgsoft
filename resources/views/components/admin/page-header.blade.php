@props([
    'title',
    'createHref' => null,
    'createLabel' => null,
    'backHref' => null,
])

<div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
    <div class="flex min-w-0 flex-col gap-1">
        @if ($backHref)
            <a href="{{ $backHref }}" class="inline-flex min-h-12 items-center gap-1.5 self-start text-[0.94rem] text-muted no-underline hover:text-red-text" data-back-link>
                <span aria-hidden="true">&larr;</span> {{ __('admin.common.back_to_list') }}
            </a>
        @endif
        <h1 class="break-words text-[1.65rem] md:text-[2rem]">{{ $title }}</h1>
    </div>

    @if ($createHref)
        <x-button :href="$createHref" class="w-full md:w-auto" data-create-link>
            <span aria-hidden="true">+</span> {{ $createLabel }}
        </x-button>
    @endif
</div>
