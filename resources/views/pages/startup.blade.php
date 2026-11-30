@php
    use App\Enums\LeadType;
    use App\Enums\StartupProjectStatus;
    use App\Support\LeadLink;

    $pilot = fn (string $source): string => LeadLink::to(LeadType::StartupPilot, $source);
    $crumbs = [['label' => __('ui.nav.home'), 'url' => route('home')], ['label' => __('ui.nav.startup'), 'url' => null]];
    $bands = 'scroll-mt-20 border-t border-line py-13 md:py-18 lg:py-22';
    $layers = config('startup.layers', []);
@endphp
<x-layouts.app :title="__('startup.meta.title')" :description="__('startup.meta.description')"
               :headerCta="['label' => __('startup.cta.pilot_short'), 'href' => $pilot('startup_header'), 'variant' => 'ghost']">
    <x-slot:mobileCta>
        <x-button :href="$pilot('startup_sticky')" full>{{ __('startup.cta.pilot') }}</x-button>
    </x-slot:mobileCta>

    <x-page-hero :crumbs="$crumbs" :eyebrow="__('startup.hero.eyebrow')" :title="__('startup.hero.title')" :accent="__('startup.hero.accent')" :lead="__('startup.hero.lead')">
        <x-button :href="$pilot('startup_hero')">{{ __('startup.cta.pilot') }}</x-button>
        <x-button href="#roadmap" variant="ghost">{{ __('startup.hero.secondary') }}</x-button>
        <x-slot:chips>
            <nav aria-label="{{ __('startup.hero.chips_label') }}">
                <ul class="flex flex-wrap gap-2">
                    @foreach (array_keys($layers) as $layer)
                        <li>
                            <a href="#layer-{{ $layer }}" class="tag inline-flex min-h-12 items-center rounded-full border border-line px-4 no-underline hover:border-ink hover:text-ink">{{ __('startup.layers.'.$layer) }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </x-slot:chips>
    </x-page-hero>

    <section id="vision" class="{{ $bands }}">
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header marker :eyebrow="__('startup.vision.eyebrow')" :title="__('startup.vision.title')" />
            <ul class="grid gap-3 md:gap-4 lg:grid-cols-3">
                @foreach (['one_base', 'connected', 'ai'] as $item)
                    <x-card tag="li">
                        <h3>{{ __('startup.vision.'.$item.'.title') }}</h3>
                        <p class="text-muted">{{ __('startup.vision.'.$item.'.text') }}</p>
                    </x-card>
                @endforeach
            </ul>
        </div>
    </section>

    <section id="projects" class="band-surface bg-surface {{ $bands }}">
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header marker :eyebrow="__('startup.projects.eyebrow')" :title="__('startup.projects.title')" :lead="__('startup.projects.lead')" />
            <div class="flex flex-col gap-10">
                @foreach ($layers as $layer => $projects)
                    <section id="layer-{{ $layer }}" class="grid scroll-mt-20 gap-4 lg:grid-cols-[220px_1fr] lg:gap-8">
                        <div class="flex items-baseline gap-3 lg:flex-col lg:gap-1">
                            <span class="font-mono text-[0.8rem] tracking-[0.08em] text-muted" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                            <h3>{{ __('startup.layers.'.$layer) }}</h3>
                        </div>
                        <ul class="grid gap-3 md:grid-cols-2 md:gap-4 lg:grid-cols-3">
                            @foreach ($projects as $key => $project)
                                @php($status = StartupProjectStatus::tryFrom((string) ($project['status'] ?? '')))
                                <x-card tag="li">
                                    <h4 class="break-words">{{ $project['name'] }}</h4>
                                    @if ($status || ! empty($project['claude']))
                                        <div class="flex flex-wrap gap-2">
                                            @if ($status)
                                                <x-status-pill :status="$status" />
                                            @endif
                                            @if (! empty($project['claude']))
                                                <span class="tag rounded-full border border-line px-2.5 py-0.5">{{ __('startup.badge.claude') }}</span>
                                            @endif
                                        </div>
                                    @endif
                                    <p class="text-muted">{{ __('startup.projects.items.'.$key) }}</p>
                                </x-card>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        </div>
    </section>

    <section id="roadmap" class="{{ $bands }}">
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header marker :eyebrow="__('startup.roadmap.eyebrow')" :title="__('startup.roadmap.title')" :lead="__('startup.roadmap.lead')" />
            <ol class="grid gap-3 md:gap-4 lg:grid-cols-3">
                @foreach ([1, 2, 3] as $phase)
                    <x-card tag="li">
                        <p class="tag">{{ __('startup.roadmap.phases.'.$phase.'.name') }}</p>
                        <ul class="flex flex-col gap-1.5 font-semibold">
                            @foreach (__('startup.roadmap.phases.'.$phase.'.items') as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </x-card>
                @endforeach
            </ol>
        </div>
    </section>

    <section id="pilot" class="panel-dark scroll-mt-20 border-t border-line py-13 md:py-18 lg:py-22">
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header :title="__('startup.pilot.title')" :lead="__('startup.pilot.lead')" />
            @env('local')
                <x-card class="mb-6 max-w-[760px] border-dashed"><p class="tag">[PLACEHOLDER: pilot partner terms: who qualifies, what the partner gets]</p></x-card>
            @endenv
            <div data-hide-mobile-cta class="grid md:flex">
                <x-button :href="$pilot('startup_final')">{{ __('startup.cta.pilot') }}</x-button>
            </div>
        </div>
    </section>
</x-layouts.app>
