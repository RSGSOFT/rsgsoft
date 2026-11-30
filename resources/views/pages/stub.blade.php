<x-layouts.app :title="__('ui.nav.'.$page)">
    <section class="py-13 md:py-18 lg:py-22">
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header :eyebrow="__('ui.stub.in_progress')" :title="__('ui.nav.'.$page)" :lead="__('ui.stub.in_progress_lead')" level="1" />
            @unless ($page === 'home')
                <x-button :href="route('home')" variant="ghost">{{ __('ui.stub.back_home') }}</x-button>
            @endunless
        </div>
    </section>
</x-layouts.app>
