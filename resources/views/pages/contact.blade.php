{{-- Contact page + lead form (home.md §4.12). $context: App\Support\LeadContext. Contact values stay placeholders until the owner supplies them: no tel:/mailto: links. --}}
<x-layouts.app :title="__('lead_form.page.title')" :description="__('lead_form.page.lead')">
    <x-slot:mobileCta>
        <x-button href="#lead-form" full>{{ __('lead_form.cta_scroll') }}</x-button>
    </x-slot:mobileCta>

    <div class="mx-auto max-w-[1160px] px-4">
        <x-breadcrumbs :items="[['label' => __('ui.nav.home'), 'url' => route('home')], ['label' => __('ui.nav.contact'), 'url' => null]]" class="pt-1" />
    </div>

    <section class="pb-13 pt-4 md:pb-18 lg:pb-22">
        <div class="mx-auto grid max-w-[1160px] gap-8 px-4 lg:grid-cols-[0.9fr_1.1fr] lg:content-start lg:items-start lg:gap-x-12 lg:gap-y-8">
            <x-section-header level="1" class="!mb-0" :eyebrow="__('lead_form.page.eyebrow')" :title="__('lead_form.page.heading')" :lead="__('lead_form.page.lead')" />

            <div class="lg:col-start-2 lg:row-span-2 lg:row-start-1">
                <x-lead-form :context="$context ?? null" />
            </div>

            <x-contacts />
        </div>
    </section>
</x-layouts.app>
