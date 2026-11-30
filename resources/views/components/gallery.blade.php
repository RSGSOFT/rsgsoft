@props([
    'images',
    'sizes' => '(min-width:1000px) 603px, calc(100vw - 32px)',
])

{{--
    Product gallery (catalog spec §5.4). $images: list of {full, src, srcset, thumb, alt} from ProductPage.
    Works with no JS: the main image and every thumb are links to the full image. catalog.js swaps the main image
    on a thumb click and opens the lightbox <dialog> on a main click. Nothing animates.
--}}
@php
    $first = $images[0];
    $many = count($images) > 1;
@endphp
<div data-gallery role="group" aria-label="{{ __('catalog.gallery.label') }}" {{ $attributes->class('flex min-w-0 flex-col gap-2') }}>
    <a href="{{ $first['full'] }}" data-gallery-main data-src="{{ $first['src'] }}" data-srcset="{{ $first['srcset'] }}" data-alt="{{ $first['alt'] }}"
       class="gallery-stage relative block aspect-video overflow-hidden rounded-xl border border-line bg-bg [.band-surface_&]:bg-bg">
        <img src="{{ $first['src'] }}" @if ($first['srcset']) srcset="{{ $first['srcset'] }}" sizes="{{ $sizes }}" @endif
             width="800" height="450" alt="{{ $first['alt'] }}" fetchpriority="high" decoding="async"
             class="absolute inset-0 size-full object-contain">
        <span class="sr-only">{{ __('catalog.gallery.enlarge') }}</span>
    </a>

    @if ($many)
        <ul class="flex gap-2 overflow-x-auto p-1">
            @foreach ($images as $image)
                <li class="shrink-0">
                    <a href="{{ $image['full'] }}" data-gallery-thumb data-src="{{ $image['src'] }}" data-srcset="{{ $image['srcset'] }}" data-alt="{{ $image['alt'] }}"
                       aria-label="{{ __('catalog.gallery.show', ['n' => $loop->iteration]) }}" @if ($loop->first) aria-current="true" @endif
                       class="grid min-h-12 w-24 place-items-center overflow-hidden rounded-md border-2 border-line bg-bg aria-[current=true]:border-red focus-visible:-outline-offset-2 [.band-surface_&]:bg-bg">
                        <img src="{{ $image['thumb'] }}" width="96" height="54" alt="" loading="lazy" decoding="async" class="h-[54px] w-24 object-contain">
                    </a>
                </li>
            @endforeach
        </ul>
    @endif

    <dialog data-lightbox aria-label="{{ __('catalog.gallery.viewer') }}" class="lightbox">
        <div class="flex items-center justify-between gap-2 border-b border-line px-3">
            <p data-lightbox-count aria-live="polite" @unless ($many) hidden @endunless class="font-mono text-[0.88rem]"></p>
            <button type="button" data-lightbox-close aria-label="{{ __('catalog.gallery.close') }}"
                    class="ml-auto grid size-12 cursor-pointer place-items-center rounded-[10px] text-ink hover:text-red-text">
                <x-icon name="close" class="size-5" />
            </button>
        </div>
        <div class="relative flex min-h-0 flex-1 items-center justify-center bg-bg p-2">
            <img data-lightbox-img alt="" class="max-h-[calc(85dvh-48px)] w-auto max-w-full object-contain">
        </div>
        @if ($many)
            <div class="flex justify-between gap-2 border-t border-line p-2">
                <button type="button" data-lightbox-prev aria-label="{{ __('catalog.gallery.prev') }}"
                        class="grid size-12 cursor-pointer place-items-center rounded-[10px] border border-line bg-surface text-ink hover:border-ink">
                    <x-icon name="prev" class="size-5" />
                </button>
                <button type="button" data-lightbox-next aria-label="{{ __('catalog.gallery.next') }}"
                        class="grid size-12 cursor-pointer place-items-center rounded-[10px] border border-line bg-surface text-ink hover:border-ink">
                    <x-icon name="next" class="size-5" />
                </button>
            </div>
        @endif
    </dialog>
</div>
