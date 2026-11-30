@props(['product' => false])

{{--
    Compare tray (catalog spec §7.6). Hidden until the store holds an item; catalog.js fills and shows it and never moves focus.
    Below 700px it replaces the sticky consultation bar (same 76px), except on the product page ($product), where it is md+ only
    and the hero toggle carries the status region instead. Strings reach JS through data attributes; the store keeps no locale.
--}}
<aside hidden data-compare-ui data-compare-tray @if ($product) data-md-only @endif
       data-url="{{ route('compare', [], false) }}"
       data-remove="{{ __('catalog.compare.remove', ['name' => ':name']) }}"
       aria-label="{{ __('catalog.compare.list') }}"
       @class([
           'compare-tray fixed inset-x-0 bottom-0 z-20 border-t border-line bg-surface',
           'max-md:hidden!' => $product,
       ])>
    @unless ($product)
        <p role="status" data-compare-status data-message="{{ __('catalog.compare.limit') }}" class="absolute inset-x-0 bottom-full border-t border-line bg-surface px-4 py-2 text-[0.88rem] empty:hidden"></p>
    @endunless
    <div class="mx-auto flex min-h-[76px] max-w-[1160px] items-center gap-2 px-4 pt-3 pb-[calc(12px+env(safe-area-inset-bottom,0px))] md:py-3">
        <ul data-compare-items class="hidden min-w-0 flex-1 items-center gap-2 md:flex"></ul>
        <div class="min-w-0 flex-1 md:flex-none">
            <p data-compare-count class="font-mono text-[0.82rem] font-medium"></p>
            <p data-compare-hint data-text="{{ __('catalog.compare.one_more') }}" class="line-clamp-2 text-[0.72rem] leading-tight text-muted md:text-[0.82rem]"></p>
        </div>
        <button type="button" data-compare-clear class="inline-flex min-h-12 cursor-pointer items-center px-2 text-[0.88rem] text-muted hover:text-ink">{{ __('catalog.compare.clear') }}</button>
        <x-button :href="route('compare', [], false)" variant="ghost" compact data-compare-go>{{ __('catalog.card.compare') }}</x-button>
    </div>
    <template data-compare-item>
        <li class="inline-flex min-w-0 items-center rounded-full border border-line pl-3">
            <span class="max-w-[200px] truncate text-[0.88rem]"></span>
            <button type="button" class="grid size-12 shrink-0 cursor-pointer place-items-center text-muted hover:text-ink">
                <x-icon name="close" />
            </button>
        </li>
    </template>
</aside>
