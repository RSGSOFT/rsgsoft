@props(['eyebrow', 'title', 'accent', 'lead', 'crumbs'])

{{-- Hero of the static pages (pages.md §1): dark panel, breadcrumbs, one h1, lead, CTA group (default slot), optional chips (chips slot). --}}
<section class="panel-dark border-b border-line">
    <div class="mx-auto max-w-[1160px] px-4">
        <div class="flex max-w-[760px] min-w-0 flex-col gap-4 py-8 md:gap-5 md:py-14 lg:py-20">
            <x-breadcrumbs :items="$crumbs" class="-mt-3" />
            <p class="eyebrow"><span aria-hidden="true">//</span> {{ $eyebrow }}</p>
            <h1>{{ $title }} <span class="text-hero-accent">{{ $accent }}</span></h1>
            <p class="max-w-[62ch] text-[1.05rem] text-muted">{{ $lead }}</p>
            <div data-hide-mobile-cta class="grid gap-2.5 pt-2 md:flex md:flex-wrap">
                {{ $slot }}
            </div>
            @isset($chips)
                {{ $chips }}
            @endisset
        </div>
    </div>
</section>
