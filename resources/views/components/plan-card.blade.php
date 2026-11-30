@props(['plan', 'single' => false])

{{--
    One plan of the product page (catalog spec §5.7). $plan is an App\Services\ProductPlan.
    Only the recommended plan has a primary button (and so carries data-hide-mobile-cta, because the phone bar is red too).
    A single plan gets a two-column layout at md so it does not look like a stranded box.
--}}
<x-card tag="article" :highlight="$plan->recommended" :data-hide-mobile-cta="$plan->recommended ? '' : null" class="gap-0 p-5 md:p-6">
    <div @class(['flex flex-1 flex-col gap-5', 'md:grid md:grid-cols-2 md:gap-x-8 md:gap-y-5' => $single])>
        <div class="flex flex-col gap-3">
            @if ($plan->recommended)
                <p class="eyebrow">{{ __('catalog.product.recommended') }}</p>
            @endif
            <h3 class="text-[1.3rem] [overflow-wrap:anywhere]">{{ $plan->name }}</h3>
            @if ($plan->licenseType)
                <p class="tag">{{ $plan->licenseType }}</p>
            @endif
            @if ($plan->priceText)
                <x-price-line :card="$plan" large />
            @endif
            @if ($plan->description)
                <p class="max-w-[62ch] text-muted">{{ $plan->description }}</p>
            @endif
        </div>

        @if ($plan->limits || $plan->includes)
            <div @class(['flex flex-col gap-4', 'md:col-start-2 md:row-span-2 md:row-start-1' => $single])>
                @if ($plan->limits)
                    <dl class="flex flex-wrap gap-x-6 gap-y-2 font-mono text-[0.8rem]">
                        @foreach ($plan->limits as $limit)
                            <div class="flex flex-col">
                                <dt class="text-muted">{{ $limit['label'] }}</dt>
                                <dd class="font-medium text-ink">{{ $limit['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
                @if ($plan->includes)
                    <ul class="flex flex-col gap-2">
                        @foreach ($plan->includes as $line)
                            <li class="flex items-start gap-2.5">
                                <x-icon name="check" class="mt-1.5 size-4 text-ok-text" />
                                <span class="min-w-0 [overflow-wrap:anywhere]">{{ $line }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        <div @class(['mt-auto', 'md:col-start-1 md:row-start-2 md:self-end' => $single])>
            <x-button :href="$plan->cta['href']" :variant="$plan->recommended ? 'primary' : 'ghost'" class="w-full md:w-auto md:min-w-[14rem]">{{ $plan->cta['label'] }}</x-button>
        </div>
    </div>
</x-card>
