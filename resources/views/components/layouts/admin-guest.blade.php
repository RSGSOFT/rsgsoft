@props(['title' => null])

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
<body class="min-h-screen">
    <main id="content" class="flex min-h-screen items-center justify-center px-4 py-10">
        <div class="flex w-full max-w-[420px] flex-col gap-6">
            <p class="flex items-center justify-center gap-2.5 font-display text-lg font-bold tracking-[0.04em]">
                <img src="{{ asset('images/rsg-logo.jpg') }}" width="34" height="34" alt="" class="size-[34px] rounded-md">
                <span>RSG <span class="text-red-text">SOFT</span></span>
                <span class="tag">{{ __('admin.brand_suffix') }}</span>
            </p>
            {{ $slot }}
        </div>
    </main>
</body>
</html>
