@props(['quiet' => false])

@php
    $urls = \App\Support\LocaleUrls::forLanguageSwitcher();
    $current = app()->getLocale();

    // Rotate the fixed locale order so the active language sits in the middle slot.
    $codes = array_keys($urls);
    $position = array_search($current, $codes, true);

    if ($position !== false) {
        $count = count($codes);
        $shift = $position - intdiv($count, 2);
        $rotated = [];

        for ($slot = 0; $slot < $count; $slot++) {
            $code = $codes[(($slot + $shift) % $count + $count) % $count];
            $rotated[$code] = $urls[$code];
        }

        $urls = $rotated;
    }
@endphp

<nav aria-label="{{ __('ui.a11y.language') }}" {{ $attributes->class('flex gap-0.5 rounded-full border border-line bg-bg p-[3px]') }}>
    @foreach ($urls as $code => $url)
        <a href="{{ $url }}"
           hreflang="{{ $code }}"
           lang="{{ $code }}"
           @if ($code === $current) aria-current="true" @endif
           title="{{ \App\Enums\Locale::from($code)->label() }}"
           @class([
               'inline-flex min-h-12 min-w-12 items-center justify-center rounded-full px-0 font-mono text-[0.82rem] font-medium uppercase no-underline ',
               'bg-red-fill text-red-ink' => $code === $current && ! $quiet,
               'bg-ink text-bg' => $code === $current && $quiet,
               'text-muted hover:text-ink' => $code !== $current,
           ])>{{ $code }}</a>
    @endforeach
</nav>
