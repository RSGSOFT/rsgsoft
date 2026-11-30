@inject('contacts', 'App\Services\SiteContacts')
{{-- Rendered with status 429 when the lead endpoint rate limit is hit. --}}
<x-layouts.app :title="__('lead_form.limited.title')" robots="noindex">
    <section class="py-13 md:py-18 lg:py-22">
        <div class="mx-auto flex max-w-[760px] flex-col gap-4 px-4">
            <h1 class="text-[2.15rem] md:text-[2.5rem]">{{ __('lead_form.limited.title') }}</h1>
            <x-status-message type="error" class="flex flex-col gap-2">
                <p>{{ __('leads.limit.message') }}</p>
                @if ($contacts->phone())
                    <p class="font-mono">{{ __('lead_form.limited.fallback', ['phone' => $contacts->phone()]) }}</p>
                @endif
            </x-status-message>
            <div>
                <x-button :href="route('contact')" variant="ghost">{{ __('ui.nav.contact') }}</x-button>
            </div>
        </div>
    </section>
</x-layouts.app>
