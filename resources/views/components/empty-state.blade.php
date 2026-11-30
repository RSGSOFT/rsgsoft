@props(['title', 'text' => null])

{{-- Icon, h2, text and up to two actions (slot). Actions are marked data-hide-mobile-cta by the caller when one is red. --}}
<x-card flush class="items-center gap-3 border-dashed px-4 py-10 text-center" {{ $attributes }}>
    <x-icon name="search" class="size-8 text-muted" />
    <h2 class="text-[1.3rem] md:text-[1.5rem]">{{ $title }}</h2>
    @if ($text)
        <p class="max-w-[46ch] text-muted">{{ $text }}</p>
    @endif
    <div data-hide-mobile-cta class="mt-2 flex w-full flex-col items-stretch justify-center gap-2.5 md:w-auto md:flex-row">
        {{ $slot }}
    </div>
</x-card>
