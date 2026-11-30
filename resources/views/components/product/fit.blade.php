@props(['page'])

{{-- Where it fits (catalog spec §5.9): industries, integrations by type, hardware. An empty block is omitted and the rest share the width. --}}
@php
    $blocks = count(array_filter([$page->industries, $page->integrationGroups, $page->hardware]));
@endphp
<div @class(['grid gap-8', 'lg:grid-cols-2' => $blocks === 2, 'lg:grid-cols-3' => $blocks >= 3])>
    @if ($page->industries)
        <div class="flex min-w-0 flex-col gap-3">
            <h3>{{ __('catalog.product.industries') }}</h3>
            <ul class="flex flex-wrap gap-2">
                @foreach ($page->industries as $industry)
                    <li>
                        <a href="{{ $industry['url'] }}" class="inline-flex min-h-12 items-center rounded-full border border-line bg-surface px-3.5 font-mono text-[0.8rem] no-underline hover:border-ink motion-safe:transition motion-safe:duration-150 [.band-surface_&]:bg-bg">{{ $industry['name'] }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($page->integrationGroups)
        <div class="flex min-w-0 flex-col gap-3">
            <h3>{{ __('catalog.product.integrations') }}</h3>
            @foreach ($page->integrationGroups as $group)
                <div class="flex flex-col gap-2">
                    <p class="tag">{{ $group['label'] }}</p>
                    <ul class="flex flex-col gap-2">
                        @foreach ($group['items'] as $item)
                            <li class="flex items-start gap-3">
                                @if ($item['logoUrl'])
                                    <img src="{{ $item['logoUrl'] }}" alt="" width="80" height="32" loading="lazy" decoding="async" class="h-8 w-20 shrink-0 rounded-md bg-plate object-contain p-1">
                                @endif
                                <div class="min-w-0">
                                    <p class="font-medium [overflow-wrap:anywhere]">{{ $item['name'] }}</p>
                                    @if ($item['note'])
                                        <p class="text-[0.88rem] text-muted">{{ $item['note'] }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    @endif

    @if ($page->hardware)
        <div class="flex min-w-0 flex-col gap-3">
            <h3>{{ __('catalog.product.hardware') }}</h3>
            <ul class="flex flex-col gap-2">
                @foreach ($page->hardware as $item)
                    <li>
                        <p class="font-medium [overflow-wrap:anywhere]">{{ $item['name'] }}</p>
                        @if ($item['note'])
                            <p class="text-[0.88rem] text-muted">{{ $item['note'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
            <a href="{{ $page->hardwareUrl }}" class="inline-flex min-h-12 items-center self-start text-ink underline underline-offset-[3px] hover:text-red-text">{{ __('catalog.product.hardware_service') }}</a>
        </div>
    @endif
</div>
