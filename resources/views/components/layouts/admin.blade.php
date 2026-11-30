@props(['title' => null])

@php
    /** Nav items with a route prefix are links; the rest stay "soon" until their Stage 3 screens exist. */
    $navRoutes = [
        'vendors' => 'admin.vendors',
        'categories' => 'admin.categories',
        'products' => 'admin.products',
        'industries' => 'admin.industries',
        'integrations' => 'admin.integrations',
        'hardware_types' => 'admin.hardware-types',
        'feature_groups' => 'admin.feature-groups',
        'leads' => 'admin.leads',
        'settings' => 'admin.settings',
        'privacy' => 'admin.privacy',
    ];
    $sections = [
        'catalog' => ['vendors', 'categories', 'products', 'industries', 'integrations', 'hardware_types', 'feature_groups'],
        'sales' => ['leads'],
        'site' => ['settings', 'privacy'],
    ];
    $navLink = 'flex min-h-12 items-center gap-2 rounded-[10px] px-3 font-medium no-underline';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ? $title.' | RSG SOFT Admin' : 'RSG SOFT Admin' }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{-- Alpine.js comes from Livewire's injected script bundle; isDesktop mirrors the lg breakpoint (--breakpoint-lg: 1000px in app.css). --}}
<body class="min-h-screen"
      x-data="{ sidebarOpen: false, isDesktop: window.matchMedia('(min-width: 1000px)').matches }"
      x-init="window.matchMedia('(min-width: 1000px)').addEventListener('change', (event) => { isDesktop = event.matches; if (isDesktop) { sidebarOpen = false } })"
      x-on:keydown.escape.window="sidebarOpen = false">
    <a href="#content" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded-[10px] focus:bg-surface focus:px-4 focus:py-3">{{ __('ui.a11y.skip_to_content') }}</a>

    {{-- Phone/tablet backdrop behind the open sidebar --}}
    <div x-cloak x-show="sidebarOpen" x-on:click="sidebarOpen = false" class="fixed inset-0 z-30 bg-ink/40 lg:hidden" aria-hidden="true"></div>

    <aside id="admin-sidebar"
           class="fixed inset-y-0 left-0 z-40 flex w-[272px] -translate-x-full flex-col border-r border-line bg-surface motion-safe:transition-transform motion-safe:duration-200 data-[open=true]:translate-x-0 lg:translate-x-0"
           data-open="false" x-bind:data-open="sidebarOpen.toString()" x-bind:inert="! sidebarOpen && ! isDesktop">
        <div class="flex min-h-16 items-center gap-2.5 border-b border-line px-4">
            <a href="{{ route('admin.dashboard') }}" class="flex min-h-12 items-center gap-2.5 font-display text-base font-bold tracking-[0.04em] no-underline">
                <img src="{{ asset('images/rsg-logo.jpg') }}" width="30" height="30" alt="" class="size-[30px] rounded-md">
                <span>RSG <span class="text-red-text">SOFT</span></span>
            </a>
            <span class="tag">{{ __('admin.brand_suffix') }}</span>
        </div>

        <nav aria-label="{{ __('admin.a11y.admin_navigation') }}" class="flex flex-1 flex-col gap-5 overflow-y-auto px-3 py-4">
            <div>
                <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif
                   @class([
                       $navLink,
                       'bg-red-soft text-red-text' => request()->routeIs('admin.dashboard'),
                       'hover:text-red-text' => ! request()->routeIs('admin.dashboard'),
                   ])>{{ __('admin.nav.dashboard') }}</a>
            </div>

            @foreach ($sections as $section => $items)
                <div class="flex flex-col gap-0.5">
                    <p class="tag px-3 pb-1">{{ __('admin.nav.section_'.$section) }}</p>
                    @foreach ($items as $item)
                        @if (isset($navRoutes[$item]))
                            @php($isCurrent = request()->routeIs($navRoutes[$item].'.*'))
                            <a href="{{ route($navRoutes[$item].'.index') }}" @if ($isCurrent) aria-current="page" @endif data-admin-nav="{{ $item }}"
                               @class([
                                   $navLink,
                                   'bg-red-soft text-red-text' => $isCurrent,
                                   'hover:text-red-text' => ! $isCurrent,
                               ])>{{ __('admin.nav.'.$item) }}</a>
                            @continue
                        @endif
                        <span aria-disabled="true" class="{{ $navLink }} justify-between text-muted">
                            {{ __('admin.nav.'.$item) }}
                            <span class="tag text-[0.62rem]">{{ __('admin.nav.soon') }}</span>
                        </span>
                    @endforeach
                </div>
            @endforeach
        </nav>
    </aside>

    <div class="flex min-h-screen flex-col lg:pl-[272px]">
        <header class="sticky top-0 z-20 border-b border-line bg-surface">
            <div class="flex min-h-16 items-center gap-2.5 px-4">
                <button type="button" x-on:click="sidebarOpen = ! sidebarOpen" x-bind:aria-expanded="sidebarOpen.toString()" aria-expanded="false" aria-controls="admin-sidebar"
                        aria-label="{{ __('admin.a11y.toggle_sidebar') }}" data-admin-sidebar-toggle
                        class="grid size-12 shrink-0 cursor-pointer place-items-center rounded-[10px] border border-line bg-surface text-ink lg:hidden">
                    <svg class="size-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>

                <p class="min-w-0 truncate font-display font-semibold">{{ $title }}</p>

                <div class="ml-auto flex items-center gap-2.5">
                    <span class="hidden max-w-[22ch] truncate text-[0.94rem] text-muted md:inline" data-admin-user>{{ auth()->user()?->name }}</span>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <x-button type="submit" variant="ghost" class="px-4" data-admin-logout>{{ __('admin.logout') }}</x-button>
                    </form>
                </div>
            </div>
        </header>

        <main id="content" class="flex-1 px-4 py-6 md:py-8">
            <div class="mx-auto flex max-w-[1160px] flex-col gap-6">
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
