@props(['link', 'variant' => 'primary', 'full' => false, 'compact' => false])

{{-- A ProductPageCtas link (label, href, external). External ones leave the site: new tab, sponsored rel, arrow icon, always ghost by the caller. --}}
<x-button :href="$link['href']" :variant="$variant" :full="$full" :compact="$compact"
          :rel="$link['external'] ? 'sponsored nofollow noopener' : null"
          :target="$link['external'] ? '_blank' : null"
          {{ $attributes }}>
    {{ $link['label'] }}
    @if ($link['external'])
        <x-icon name="external" />
        <span class="sr-only">{{ __('catalog.a11y.new_tab') }}</span>
    @endif
</x-button>
