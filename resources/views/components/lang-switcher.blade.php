@props(['quiet' => false])

@php
    $urls = \App\Support\LocaleUrls::forLanguageSwitcher();
    $current = app()->getLocale();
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
