{{-- Standalone on purpose: an unmatched URL never passes SetLocale, so route() and the site layout would fail here. Links are built from the URL's locale prefix. --}}
@php
    use App\Enums\Locale;

    $locale = Locale::tryFrom((string) request()->segment(1))?->value ?? Locale::default()->value;
    app()->setLocale($locale);

    $links = [
        '' => __('ui.nav.home'),
        '/solutions' => __('ui.nav.software'),
        '/services' => __('ui.nav.services'),
        '/auto-id' => __('ui.nav.auto_id'),
        '/contact' => __('ui.nav.contact'),
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ __('ui.not_found.title') }} | RSG SOFT</title>
    <meta name="robots" content="noindex">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen">
    <header class="border-b border-line bg-surface">
        <div class="mx-auto max-w-[1160px] px-4 py-2">
            <a href="{{ url("/{$locale}") }}" aria-label="{{ __('ui.a11y.home_link') }}" class="inline-flex min-h-12 items-center gap-2.5 font-display text-[1.05rem] font-bold tracking-[0.04em] no-underline">
                <img src="{{ asset('images/rsg-logo.jpg') }}" width="34" height="34" alt="" class="size-[34px] rounded-md">
                <span>RSG <span class="text-red-text">SOFT</span></span>
            </a>
        </div>
    </header>

    <main id="content" class="mx-auto flex max-w-[720px] flex-col gap-4 px-4 py-13 md:py-18">
        <p class="eyebrow"><span aria-hidden="true">//</span> 404</p>
        <h1 class="text-[2.15rem] md:text-[2.5rem] lg:text-[3rem]">{{ __('ui.not_found.title') }}</h1>
        <p class="text-[1.02rem] text-muted">{{ __('ui.not_found.text') }}</p>

        <x-search-form :action="url('/'.$locale.'/search')" id="not-found-q" class="mt-2" />

        <nav aria-label="{{ __('ui.not_found.sections') }}" class="mt-4">
            <p class="tag mb-1">{{ __('ui.not_found.sections') }}</p>
            <ul class="flex flex-wrap gap-x-5">
                @foreach ($links as $path => $label)
                    <li><a href="{{ url("/{$locale}{$path}") }}" class="inline-flex min-h-12 items-center font-medium hover:text-red-text">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>
    </main>
</body>
</html>
