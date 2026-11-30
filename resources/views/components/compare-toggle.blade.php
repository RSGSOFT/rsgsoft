@props(['slug', 'name'])

{{--
    Compare checkbox (catalog spec §7.6). State lives in localStorage (catalog.js); without JS the whole control is hidden by
    `html:not(.js) [data-compare-ui]`. The product name is sr-only text so the accessible name starts with the visible label.
    autocomplete="off" keeps browsers from restoring a stale tick; JS sets the real state from the store.
--}}
<label data-compare-ui {{ $attributes->class('relative z-10 inline-flex min-h-12 cursor-pointer items-center gap-2 text-[0.88rem]') }}>
    <input type="checkbox" class="check" autocomplete="off" data-compare-toggle data-slug="{{ $slug }}" data-name="{{ $name }}">
    <span>{{ __('catalog.card.compare') }}</span><span class="sr-only"> {{ $name }}</span>
</label>
