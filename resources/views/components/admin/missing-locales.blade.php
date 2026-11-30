@props(['missing' => []])

{{-- Shows which languages have no text (nothing when all are filled). --}}
@if ($missing !== [])
    <span class="flex flex-wrap items-center gap-1.5" data-missing-locales="{{ implode(',', $missing) }}">
        <span class="text-[0.82rem] text-muted">{{ __('admin.common.missing_locales') }}</span>
        @foreach ($missing as $locale)
            <span class="rounded-full border border-red px-2 py-px font-mono text-[0.68rem] font-medium uppercase tracking-[0.08em] text-red-text">{{ $locale }}</span>
        @endforeach
    </span>
@endif
