@props(['groups'])

{{-- Feature groups as native <details> (catalog spec §5.8). `open` comes from the page model: the first group. Only yes, partial and add-on rows arrive here. --}}
<div class="grid gap-3 lg:grid-cols-2 lg:items-start lg:gap-4">
    @foreach ($groups as $group)
        <details @if ($group['open']) open @endif class="rounded-xl border border-line bg-surface [.band-surface_&]:bg-bg">
            <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 rounded-xl px-5 py-2 focus-visible:-outline-offset-2">
                <h3 class="text-[1.08rem] [overflow-wrap:anywhere]">{{ $group['name'] }}</h3>
                <span class="flex shrink-0 items-center gap-3">
                    <span class="font-mono text-[0.8rem] text-muted">{{ $group['count'] }}</span>
                    <x-icon name="chevron" class="chevron size-5 motion-safe:transition-transform motion-safe:duration-150" />
                </span>
            </summary>
            <ul class="flex flex-col gap-3 border-t border-line px-5 py-4">
                @foreach ($group['features'] as $feature)
                    <li class="flex flex-col gap-0.5">
                        <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-0.5">
                            <span class="min-w-0 font-medium [overflow-wrap:anywhere]">{{ $feature['name'] }}</span>
                            <x-feature-value :value="$feature['value']" class="text-[0.88rem]" />
                        </div>
                        @if ($feature['description'])
                            <p class="text-[0.88rem] text-muted">{{ $feature['description'] }}</p>
                        @endif
                        @if ($feature['note'])
                            <p class="text-[0.88rem] text-muted">{{ $feature['note'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </details>
    @endforeach
</div>
