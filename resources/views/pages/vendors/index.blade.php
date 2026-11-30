{{-- Vendor list (catalog spec §6.3). Data: VendorDirectory::listing(). --}}
<x-layouts.app :title="$seo['title']" :description="$seo['description']" :robots="$seo['robots']" :canonical="$seo['canonical']">
    <div class="mx-auto max-w-[1160px] px-4">
        <x-breadcrumbs :items="$breadcrumbs" class="pt-1" />

        <header class="flex flex-col gap-3 pb-4 pt-2 md:pb-6">
            <p class="eyebrow"><span aria-hidden="true">//</span> {{ __('catalog.vendor.eyebrow') }}</p>
            <h1 class="text-[2.15rem] md:text-[2.5rem] lg:text-[3rem]">{{ __('catalog.vendor.title') }}</h1>
            <p class="max-w-[62ch] text-[1.02rem] text-muted">{{ __('catalog.vendor.lead') }}</p>
        </header>

        <section class="pb-13 pt-4 md:pb-18">
            @if ($vendors === [])
                <x-empty-state :title="__('catalog.vendor.none')">
                    <x-button :href="$emptyLeadUrl">{{ __('catalog.cta.find') }}</x-button>
                </x-empty-state>
            @else
                <h2 class="sr-only">{{ __('catalog.results.heading') }}</h2>
                <ul class="grid items-stretch gap-3 md:grid-cols-2 md:gap-4 lg:grid-cols-3">
                    @foreach ($vendors as $vendor)
                        <x-vendor-card :vendor="$vendor" variant="compact" />
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    @if ($vendors !== [])
        <section class="band-surface border-t border-line bg-surface py-13 md:py-18">
            <div class="mx-auto max-w-[1160px] px-4">
                <x-section-header :title="__('catalog.help.title')" :lead="__('catalog.help.text')" />
                <div data-hide-mobile-cta class="grid md:flex">
                    <x-button :href="$helpLeadUrl">{{ __('ui.cta.consultation') }}</x-button>
                </div>
            </div>
        </section>
    @endif
</x-layouts.app>
