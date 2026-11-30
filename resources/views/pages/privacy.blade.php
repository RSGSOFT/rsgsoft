{{--
    Privacy policy. Data: App\Services\PrivacyPolicy::forCurrentLocale(). The text is plain text from the admin (/admin/privacy):
    every paragraph is printed escaped, never as HTML; single line breaks inside a paragraph are kept by whitespace-pre-line.
--}}
<x-layouts.app :title="__('ui.privacy.title')" :description="__('ui.privacy.description')">
    <div class="mx-auto max-w-[1160px] px-4">
        <x-breadcrumbs :items="[['label' => __('ui.nav.home'), 'url' => route('home')], ['label' => __('ui.privacy.title'), 'url' => null]]" class="pt-1" />
    </div>

    <section class="pb-13 pt-4 md:pb-18 lg:pb-22">
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header level="1" :title="__('ui.privacy.title')" />

            @if ($policy['updated_at'])
                <p class="mb-7 text-muted" data-privacy-updated>
                    {{ __('ui.privacy.updated_at') }}
                    <time datetime="{{ $policy['updated_at']->toDateString() }}">{{ $policy['updated_at']->format('d.m.Y') }}</time>
                </p>
            @endif

            <div class="flex max-w-[70ch] flex-col gap-4" data-privacy-text>
                @foreach ($policy['paragraphs'] as $paragraph)
                    <p class="whitespace-pre-line">{{ $paragraph }}</p>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts.app>
