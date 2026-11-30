@props(['steps', 'label'])

{{-- Implementation steps as an ordered list (home.md §4.6): number tile, title, connector line (CSS, hidden from AT). Titles only: no durations or prices without the owner. --}}
<ol aria-label="{{ $label }}" {{ $attributes->class('steps grid gap-4 lg:grid-cols-5 lg:gap-6') }}>
    @foreach ($steps as $step)
        <li class="flex items-center gap-4 lg:flex-col lg:items-start lg:gap-3">
            <span @class([
                'grid size-10 shrink-0 place-items-center rounded-[10px] border font-mono text-[0.88rem] font-medium',
                'border-transparent bg-red-fill text-red-ink' => $loop->first,
                'border-line bg-surface text-ink [.band-surface_&]:bg-bg' => ! $loop->first,
            ]) aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
            <span class="text-[1.02rem] font-semibold">{{ $step }}</span>
        </li>
    @endforeach
</ol>
