@props(['title' => null, 'description' => null, 'robots' => null, 'canonical' => null, 'image' => null, 'headerCta' => null, 'mobileCta' => null])

@php
    $locale = app()->getLocale();
    $group = [
        ['route' => 'solutions.index', 'match' => 'solutions.*', 'label' => __('ui.nav.software'), 'hint' => __('ui.nav.hints.software')],
        ['route' => 'services', 'match' => 'services', 'label' => __('ui.nav.services'), 'hint' => __('ui.nav.hints.services')],
        ['route' => 'auto-id', 'match' => 'auto-id', 'label' => __('ui.nav.auto_id'), 'hint' => __('ui.nav.hints.auto_id')],
    ];
    $groupActive = collect($group)->contains(fn ($item) => request()->routeIs($item['match']));
    $topNav = [
        ['route' => 'startup', 'match' => 'startup', 'label' => __('ui.nav.startup')],
        ['route' => 'contact', 'match' => 'contact', 'label' => __('ui.nav.contact')],
    ];
    $footerSolutions = [
        ['route' => 'solutions.index', 'label' => __('ui.nav.software')],
        ['route' => 'services', 'label' => __('ui.nav.development')],
        ['route' => 'auto-id', 'label' => __('ui.nav.auto_id')],
    ];
    $contacts = app(\App\Services\SiteContacts::class);
    // The privacy policy link shows once the owner has filled the policy in at /admin/privacy.
    $footerCompany = [
        ['route' => 'startup', 'label' => __('ui.nav.startup')],
        ['route' => 'vendors.index', 'label' => __('ui.nav.partners')],
        ['route' => 'contact', 'label' => __('ui.nav.contact')],
        ...($contacts->hasPrivacyPolicy() ? [['route' => 'privacy', 'label' => __('ui.footer.privacy')]] : []),
    ];
    $alternates = \App\Support\LocaleUrls::forCurrentRoute();
    $pageTitle = $title ? $title.' | RSG SOFT' : 'RSG SOFT';
    $canonical ??= \App\Support\LocaleUrls::canonicalForCurrentRoute();
    $description = filled($description) ? $description : __('home.meta.description');
    $currentLocale = \App\Enums\Locale::from($locale);
    // Only a real page image is wide enough for the large card; the logo is square.
    $socialImage = filled($image) ? url($image) : asset('images/rsg-logo.jpg');
    // headerCta: ['label' => string, 'href' => string, 'variant' => 'primary'|'ghost']; defaults to the site-wide consultation link.
    $headerCta ??= ['label' => __('ui.cta.consultation'), 'href' => route('contact', ['source' => 'header']), 'variant' => 'primary'];
    // Late fonts moved the page by 0.13 CLS on mobile, so the ones above the fold load early. Headings use the latin file in every locale.
    $fontSubset = $locale === 'ru' ? 'cyrillic' : 'latin';
    $preloadedFonts = [
        "node_modules/@fontsource/ibm-plex-sans/files/ibm-plex-sans-{$fontSubset}-400-normal.woff2",
        "node_modules/@fontsource/ibm-plex-sans/files/ibm-plex-sans-{$fontSubset}-600-normal.woff2",
        "node_modules/@fontsource/ibm-plex-mono/files/ibm-plex-mono-{$fontSubset}-400-normal.woff2",
        'node_modules/@fontsource/chakra-petch/files/chakra-petch-latin-700-normal.woff2',
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $description }}">
    @if ($robots)
        <meta name="robots" content="{{ $robots }}">
    @endif
    @if ($canonical)
        <link rel="canonical" href="{{ $canonical }}">
    @endif
    @foreach ($alternates as $code => $url)
        <link rel="alternate" hreflang="{{ $code }}" href="{{ $url }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $alternates[\App\Enums\Locale::default()->value] }}">
    <meta property="og:site_name" content="RSG SOFT">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $description }}">
    @if ($canonical)
        <meta property="og:url" content="{{ $canonical }}">
    @endif
    <meta property="og:image" content="{{ $socialImage }}">
    <meta property="og:locale" content="{{ $currentLocale->ogLocale() }}">
    @foreach (\App\Enums\Locale::cases() as $otherLocale)
        @continue($otherLocale === $currentLocale)
        <meta property="og:locale:alternate" content="{{ $otherLocale->ogLocale() }}">
    @endforeach
    <meta name="twitter:card" content="{{ filled($image) ? 'summary_large_image' : 'summary' }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <script>document.documentElement.classList.add('js')</script>
    @foreach ($preloadedFonts as $font)
        <link rel="preload" href="{{ \Illuminate\Support\Facades\Vite::asset($font) }}" as="font" type="font/woff2" crossorigin>
    @endforeach
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen pb-[calc(76px+env(safe-area-inset-bottom,0px))] md:pb-0">
    <a href="#content" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded-[10px] focus:bg-surface focus:px-4 focus:py-3">{{ __('ui.a11y.skip_to_content') }}</a>

    <header class="sticky top-0 z-20 border-b border-line bg-surface">
        <div class="mx-auto max-w-[1160px] px-4">
            <div class="flex items-center gap-2.5 py-2">
                {{-- No href on the home page itself: the logo must not reload it. --}}
                <a @unless (request()->routeIs('home')) href="{{ route('home') }}" aria-label="{{ __('ui.a11y.home_link') }}" @endunless class="flex min-h-12 shrink-0 items-center gap-2 whitespace-nowrap font-display text-base font-bold tracking-[0.04em] no-underline md:gap-2.5 md:text-[1.05rem]">
                    <img src="{{ asset('images/rsg-logo.jpg') }}" width="34" height="34" alt="" class="size-[34px] rounded-md">
                    <span>RSG<span class="max-[399px]:hidden"> <span class="text-red-text">SOFT</span></span></span>
                </a>

                <nav aria-label="{{ __('ui.a11y.main_navigation') }}" class="ml-6 hidden items-center gap-1 lg:flex">
                    <div data-dropdown class="relative">
                        <button type="button" data-dropdown-toggle aria-expanded="false" aria-controls="nav-solutions-menu" @if ($groupActive) aria-current="true" @endif
                                @class([
                                    'inline-flex min-h-12 cursor-pointer items-center gap-1.5 rounded-[10px] px-3 font-medium hover:text-red-text',
                                    'text-red-text' => $groupActive,
                                ])>
                            {{ __('ui.nav.solutions_group') }}
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div id="nav-solutions-menu" data-dropdown-panel hidden class="absolute left-0 top-full z-30 w-80 rounded-[14px] border border-line bg-surface p-2 shadow-lg">
                            @foreach ($group as $item)
                                <a href="{{ route($item['route']) }}" @if (request()->routeIs($item['match'])) aria-current="page" @endif
                                   @class([
                                       'flex min-h-12 flex-col justify-center rounded-[10px] px-3 py-2 no-underline hover:bg-red-soft',
                                       'bg-red-soft' => request()->routeIs($item['match']),
                                   ])>
                                    <span @class(['font-medium', 'text-red-text' => request()->routeIs($item['match'])])>{{ $item['label'] }}</span>
                                    <span class="text-[0.88rem] text-muted">{{ $item['hint'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                    @foreach ($topNav as $item)
                        <a href="{{ route($item['route']) }}" @if (request()->routeIs($item['match'])) aria-current="page" @endif
                           @class([
                               'inline-flex min-h-12 items-center rounded-[10px] px-3 font-medium no-underline hover:text-red-text',
                               'text-red-text' => request()->routeIs($item['match']),
                           ])>{{ $item['label'] }}</a>
                    @endforeach
                </nav>

                <a href="{{ route('search') }}" aria-label="{{ __('ui.search.title') }}" class="ml-auto grid size-12 shrink-0 place-items-center rounded-[10px] text-ink hover:text-red-text max-lg:hidden">
                    <x-icon name="search" class="size-5" />
                </a>

                <x-lang-switcher class="ml-auto lg:ml-0" />

                @if ($contacts->phone())
                    <a href="{{ $contacts->phoneHref() }}" class="inline-flex min-h-12 items-center whitespace-nowrap font-mono text-[0.88rem] no-underline hover:text-red-text max-xl:hidden">{{ $contacts->phone() }}</a>
                @endif

                <x-button :href="$headerCta['href']" :variant="$headerCta['variant'] ?? 'primary'" class="max-md:hidden">{{ $headerCta['label'] }}</x-button>

                <button type="button" data-menu-toggle aria-expanded="false" aria-controls="mobile-menu" aria-label="{{ __('ui.a11y.menu') }}"
                        class="grid size-12 shrink-0 cursor-pointer place-items-center rounded-[10px] border border-line bg-surface text-ink lg:hidden">
                    <svg class="size-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
            </div>
        </div>

        <div id="mobile-menu" data-menu-panel hidden class="border-t border-line lg:hidden">
            <nav aria-label="{{ __('ui.a11y.mobile_navigation') }}" class="mx-auto max-w-[1160px] px-4 pb-3 pt-1.5">
                <x-search-form :action="route('search')" id="mobile-search-q" class="py-2" />
                <div class="border-b border-line">
                    <button type="button" data-accordion-toggle aria-expanded="false" aria-controls="mobile-solutions-menu" @if ($groupActive) aria-current="true" @endif
                            @class([
                                'flex min-h-12 w-full cursor-pointer items-center justify-between font-medium',
                                'text-red-text' => $groupActive,
                            ])>
                        {{ __('ui.nav.solutions_group') }}
                        <svg class="size-5 transition-transform motion-reduce:transition-none" data-accordion-icon viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div id="mobile-solutions-menu" hidden class="pb-2 pl-3">
                        @foreach ($group as $item)
                            <a href="{{ route($item['route']) }}" @if (request()->routeIs($item['match'])) aria-current="page" @endif
                               class="flex min-h-12 flex-col justify-center no-underline">
                                <span @class(['font-medium', 'text-red-text' => request()->routeIs($item['match'])])>{{ $item['label'] }}</span>
                                <span class="text-[0.88rem] text-muted">{{ $item['hint'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
                @foreach ($topNav as $item)
                    <a href="{{ route($item['route']) }}" @if (request()->routeIs($item['match'])) aria-current="page" @endif
                       @class([
                           'flex min-h-12 items-center border-b border-line font-medium no-underline last:border-b-0',
                           'text-red-text' => request()->routeIs($item['match']),
                       ])>{{ $item['label'] }}</a>
                @endforeach
                @if ($contacts->phone())
                    <a href="{{ $contacts->phoneHref() }}" class="flex min-h-12 items-center border-t border-line font-mono no-underline">{{ $contacts->phone() }}</a>
                @endif
            </nav>
        </div>
    </header>

    <main id="content">
        {{ $slot }}
    </main>

    <footer class="border-t border-line bg-surface">
        <div class="mx-auto grid max-w-[1160px] gap-8 px-4 py-10 md:grid-cols-2 md:py-12 lg:grid-cols-4">
            <div class="flex flex-col items-start gap-4">
                <a href="{{ route('home') }}" aria-label="{{ __('ui.a11y.home_link') }}" class="flex min-h-12 items-center gap-2.5 font-display text-lg font-bold tracking-[0.04em] no-underline">
                    <img src="{{ asset('images/rsg-logo.jpg') }}" width="34" height="34" alt="" loading="lazy" class="size-[34px] rounded-md">
                    <span>RSG <span class="text-red-text">SOFT</span></span>
                </a>
                <p class="max-w-[32ch] text-muted">{{ __('ui.footer.tagline') }}</p>
                <x-lang-switcher quiet />
            </div>
            <nav aria-labelledby="footer-solutions-title" class="flex flex-col">
                <p id="footer-solutions-title" class="tag mb-1">{{ __('ui.footer.solutions') }}</p>
                @foreach ($footerSolutions as $item)
                    <a href="{{ route($item['route']) }}" class="inline-flex min-h-12 items-center no-underline hover:text-red-text">{{ $item['label'] }}</a>
                @endforeach
            </nav>
            <nav aria-labelledby="footer-company-title" class="flex flex-col">
                <p id="footer-company-title" class="tag mb-1">{{ __('ui.footer.company') }}</p>
                @foreach ($footerCompany as $item)
                    <a href="{{ route($item['route']) }}" class="inline-flex min-h-12 items-center no-underline hover:text-red-text">{{ $item['label'] }}</a>
                @endforeach
            </nav>
            @if ($contacts->items() !== [])
                <div class="flex flex-col gap-4">
                    <p class="tag">{{ __('ui.footer.contacts') }}</p>
                    <dl class="flex flex-col gap-3">
                        @foreach ($contacts->items() as $item)
                            <div class="flex flex-col gap-0.5">
                                <dt class="tag text-red-text">{{ __('ui.footer.'.$item['key']) }}</dt>
                                <dd>
                                    @if ($item['href'])
                                        <a href="{{ $item['href'] }}" class="inline-flex min-h-12 items-center no-underline hover:text-red-text">{{ $item['value'] }}</a>
                                    @else
                                        {{ $item['value'] }}
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif
        </div>
        <div class="border-t border-line">
            <p class="mx-auto max-w-[1160px] px-4 py-4 text-[0.88rem] text-muted">&copy; {{ date('Y') }} RSG SOFT. {{ __('ui.footer.rights') }}</p>
        </div>
    </footer>

    <div data-mobile-cta class="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-surface px-4 pt-3 pb-[calc(12px+env(safe-area-inset-bottom,0px))] md:hidden">
        @if ($mobileCta && $mobileCta->isNotEmpty())
            {{ $mobileCta }}
        @else
            <x-button :href="route('contact', ['source' => 'sticky'])" full>{{ __('ui.cta.consultation') }}</x-button>
        @endif
    </div>
</body>
</html>
