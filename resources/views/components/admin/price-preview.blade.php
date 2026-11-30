@props(['preview'])

{{-- Live price text as the public site will show it (from App\Actions\Admin\Catalog\PreviewPrice). --}}
<div {{ $attributes->class(['flex flex-col gap-1 rounded-[10px] border border-line bg-bg px-3.5 py-3']) }} aria-live="polite">
    <span class="tag">{{ __('admin.products.price_preview') }}</span>
    <span class="font-mono font-medium" data-price-text>{{ $preview['text'] }}</span>
    @if ($preview['hint'])
        <span class="text-[0.82rem] text-muted" data-price-hint>{{ $preview['hint'] }}</span>
    @endif
</div>
