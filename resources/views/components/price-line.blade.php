@props(['card', 'large' => false])

{{-- Price slot of a card (catalog spec §3.3). Text always comes from the formatter via ProductCard; nothing is computed here. --}}
<p {{ $attributes->class(['min-h-[1.4em] font-mono leading-[1.4] tabular-nums', 'text-[0.88rem]' => ! $large, 'text-[1.05rem]' => $large]) }}>
    @if ($card->leadUrl)
        <a href="{{ $card->leadUrl }}" class="relative z-10 -my-3.5 inline-flex min-h-12 items-center text-ink underline underline-offset-[3px] hover:text-red-text">{{ $card->comingSoon ? __('catalog.card.ask') : __('catalog.cta.request_price') }}</a>
    @elseif ($card->price->isFree())
        <span class="font-medium text-ok-text">{{ $card->priceText }}</span>
    @elseif ($card->price->isOnRequest())
        <span class="font-normal text-muted">{{ $card->priceText }}</span>
    @elseif ($card->priceText)
        <span class="font-medium text-ink">{{ $card->priceText }}</span>
    @endif
</p>
