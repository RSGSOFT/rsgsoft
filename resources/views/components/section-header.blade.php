@props(['eyebrow' => null, 'title', 'lead' => null, 'level' => 2, 'id' => null, 'marker' => false])

<div {{ $attributes->class('mb-7 flex max-w-[760px] flex-col gap-3') }}>
    @if ($eyebrow)
        <p class="eyebrow">@if ($marker)<span aria-hidden="true">//</span> @endif{{ $eyebrow }}</p>
    @endif
    <h{{ $level }} @if ($id) id="{{ $id }}" @endif>{{ $title }}</h{{ $level }}>
    @if ($lead)
        <p class="max-w-[62ch] text-[1.02rem] text-muted">{{ $lead }}</p>
    @endif
</div>
