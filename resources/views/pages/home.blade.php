{{-- Home (home.md). Built: 1 hero, 3 what we do, 4 featured, 5 find, 6 how, 7 Auto-ID, 9 startup, 10 ways to start, 12 form + contacts.
     Left out until the owner confirms data: 2 partner strip, 8 trust, 11 FAQ. $featured, $categories, $industries, $hardwareTypes come from HomePage. --}}
@php
    use App\Enums\LeadType;
    use App\Support\LeadLink;

    $directions = [
        ['route' => 'solutions.index', 'key' => 'software', 'label' => __('ui.nav.software'), 'text' => __('home.solutions.software'), 'icon' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>'],
        ['route' => 'services', 'anchor' => '#development', 'key' => 'development', 'label' => __('ui.nav.development'), 'text' => __('home.solutions.services'), 'icon' => '<path d="m8 8-4 4 4 4M16 8l4 4-4 4M14 5l-4 14"/>'],
        ['route' => 'auto-id', 'key' => 'auto_id', 'label' => __('ui.nav.auto_id'), 'text' => __('home.solutions.auto_id'), 'icon' => '<path d="M4 6v12M8 6v12M12 6v12M16 6v12M20 6v12"/>'],
        ['route' => 'services', 'anchor' => '#support', 'key' => 'support', 'label' => __('home.solutions.support_title'), 'text' => __('home.solutions.support'), 'icon' => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L4 17v3h3l5.3-5.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.2-.5-.5-2.2z"/>'],
    ];
    // Decorative network: hub in the middle, product and integration types around it.
    $hub = [180, 160];
    $nodes = [
        ['POS', 50, 40], ['ERP', 310, 40], ['CRM', 320, 160],
        ['1C', 310, 280], [__('home.hero.nodes.scanner'), 50, 280], [__('home.hero.nodes.printer'), 40, 160],
    ];
    // Startup layers and project names: requirements §7. Names are brands, so they are not translated. No statuses: none are confirmed.
    $layers = [
        'core' => ['RSG Hub', 'RSG Connect'],
        'devices' => ['RSG POS', 'RSG Scale', 'RSG Shelf', 'RSG SelfCheck', 'RSG Kiosk'],
        'mobile' => ['RSG Mobile', 'RSG Shop'],
        'intelligence' => ['RSG Insight', 'RSG Docs AI', 'RSG Guard'],
    ];
    $chipLink = 'inline-flex min-h-12 items-center gap-2 rounded-full border border-line bg-surface px-3.5 font-mono text-[0.8rem] no-underline hover:border-ink motion-safe:transition motion-safe:duration-150';
    $section = 'py-13 md:py-18 lg:py-22';
    $arrow = '<svg class="size-4 text-red motion-safe:transition-transform motion-safe:group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>';
@endphp
<x-layouts.app :title="__('home.meta.title')" :description="__('home.meta.description')">
    {{-- 1. Hero --}}
    <section class="hero-tech border-b border-line py-10 md:py-14 lg:py-20">
        <div class="relative mx-auto grid max-w-[1160px] items-center gap-8 px-4 lg:grid-cols-[1.1fr_0.9fr] lg:gap-12">
            <div class="flex min-w-0 flex-col gap-4 md:gap-5">
                <p class="eyebrow"><span aria-hidden="true">//</span> {{ __('home.hero.eyebrow') }}</p>
                <h1>{{ __('home.hero.title') }} <span class="text-hero-accent">{{ __('home.hero.title_accent') }}</span></h1>
                <p class="max-w-[62ch] text-[1.05rem] text-muted">{{ __('home.hero.lead') }}</p>
                <div data-hide-mobile-cta class="grid gap-2.5 pt-2 md:flex md:flex-wrap">
                    <x-button :href="route('contact', ['source' => 'home_hero'])">{{ __('ui.cta.consultation') }}</x-button>
                    <x-button :href="route('solutions.index')" variant="ghost">{{ __('home.hero.secondary') }}</x-button>
                </div>
                <ul class="flex flex-wrap gap-2 pt-1">
                    @foreach (['software', 'integrations', 'hardware'] as $chip)
                        <li class="tag rounded-full border border-line px-3 py-1">{{ __('home.hero.chips.'.$chip) }}</li>
                    @endforeach
                </ul>
            </div>

            <svg class="mx-auto h-auto w-full max-w-[300px] md:max-w-[380px] lg:max-w-none" viewBox="-4 -4 368 328" width="360" height="320" fill="none" aria-hidden="true" focusable="false">
                @foreach ($nodes as [$name, $x, $y])
                    <line class="hero-link" x1="{{ $hub[0] }}" y1="{{ $hub[1] }}" x2="{{ $x }}" y2="{{ $y }}"/>
                @endforeach
                @foreach ($nodes as [$name, $x, $y])
                    <line class="hero-link-pulse {{ $loop->odd ? 'hero-link-pulse-a' : 'hero-link-pulse-b' }}" x1="{{ $hub[0] }}" y1="{{ $hub[1] }}" x2="{{ $x }}" y2="{{ $y }}"/>
                @endforeach
                @foreach ($nodes as [$name, $x, $y])
                    <rect class="hero-node" x="{{ $x - 40 }}" y="{{ $y - 16 }}" width="80" height="32" rx="6"/>
                    <text class="hero-node-text" x="{{ $x }}" y="{{ $y + 4 }}" text-anchor="middle">{{ $name }}</text>
                @endforeach
                <rect class="hero-hub" x="{{ $hub[0] - 36 }}" y="{{ $hub[1] - 22 }}" width="72" height="44" rx="8"/>
                <text class="hero-hub-text" x="{{ $hub[0] }}" y="{{ $hub[1] + 5 }}" text-anchor="middle">RSG</text>
            </svg>
        </div>
    </section>

    {{-- 3. What we do --}}
    <section aria-labelledby="what-title" class="{{ $section }}">
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header id="what-title" marker :title="__('home.solutions.title')" />
            <ul class="grid gap-3 md:grid-cols-2 md:gap-4 lg:grid-cols-4">
                @foreach ($directions as $i => $item)
                    <li class="min-w-0">
                        <a href="{{ route($item['route']).($item['anchor'] ?? '') }}" aria-labelledby="solution-{{ $item['key'] }}-title" aria-describedby="solution-{{ $item['key'] }}-text" class="card-tech group flex h-full flex-col gap-3 rounded-xl border border-line bg-surface p-5 text-ink no-underline hover:border-red focus-visible:border-red">
                            <span class="flex items-center justify-between">
                                <span class="grid size-12 place-items-center rounded-[10px] bg-red-soft text-red">
                                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $item['icon'] !!}</svg>
                                </span>
                                <span class="font-mono text-[0.8rem] tracking-[0.08em] text-muted" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                            </span>
                            <h3 id="solution-{{ $item['key'] }}-title">{{ $item['label'] }}</h3>
                            <p id="solution-{{ $item['key'] }}-text" class="text-muted">{{ $item['text'] }}</p>
                            <span class="mt-auto inline-flex min-h-12 items-center gap-1.5 font-semibold">
                                {{ __('home.solutions.learn_more') }}
                                {!! $arrow !!}
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 4. Featured solutions: hidden when no published product is featured --}}
    @if ($featured->isNotEmpty())
        <section id="solutions" aria-labelledby="featured-title" class="band-surface scroll-mt-20 border-y border-line bg-surface {{ $section }}">
            <div class="mx-auto max-w-[1160px] px-4">
                <x-section-header id="featured-title" marker :eyebrow="__('home.featured.eyebrow')" :title="__('home.featured.title')" />
                <ul class="grid gap-4 max-md:[&>li:nth-child(n+4)]:hidden md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($featured as $product)
                        <x-product-card :product="$product" :compare="false" sizes="(min-width:1160px) 365px, (min-width:1000px) 344px, (min-width:700px) 326px, calc(100vw - 32px)" />
                    @endforeach
                </ul>
                <div class="mt-6 grid md:flex">
                    <x-button :href="route('solutions.index')" variant="ghost">{{ __('home.featured.all') }}</x-button>
                </div>
            </div>
        </section>
    @endif

    {{-- 5. Find by task and industry: each block hides when empty --}}
    @if ($categories !== [] || $industries !== [])
        <section aria-labelledby="find-title" class="{{ $section }}">
            <div class="mx-auto flex max-w-[1160px] flex-col gap-8 px-4">
                <x-section-header id="find-title" marker class="!mb-0" :eyebrow="__('home.find.eyebrow')" :title="__('home.find.title')" />
                @if ($categories !== [])
                    <div class="flex flex-col gap-3">
                        <h3 class="tag">{{ __('home.find.by_task') }}</h3>
                        <ul class="flex flex-wrap gap-2">
                            @foreach ($categories as $category)
                                <li><a href="{{ route('solutions.category', ['category' => $category['slug']]) }}" class="{{ $chipLink }}">{{ $category['name'] }} <span class="text-muted" aria-hidden="true">· {{ $category['count'] }}</span></a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if ($industries !== [])
                    <div class="flex flex-col gap-3">
                        <h3 class="tag">{{ __('home.find.by_industry') }}</h3>
                        <ul class="flex flex-wrap gap-2">
                            @foreach ($industries as $industry)
                                <li><a href="{{ route('solutions.index', ['industry' => $industry['slug']]) }}" class="{{ $chipLink }}">{{ $industry['name'] }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- 6. How we implement --}}
    <section id="how" aria-labelledby="how-title" class="band-surface scroll-mt-20 border-y border-line bg-surface {{ $section }}">
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header id="how-title" marker :eyebrow="__('home.how.eyebrow')" :title="__('home.how.title')" />
            <x-step-list :steps="array_values(__('catalog.product.steps'))" :label="__('catalog.product.steps_label')" />
            <div class="mt-8 grid md:flex">
                <x-button :href="LeadLink::to(LeadType::Consultation, 'home_how')">{{ __('home.how.cta') }}</x-button>
            </div>
        </div>
    </section>

    {{-- 7. Auto-ID equipment: service and integration (RSG SOFT does not sell equipment) --}}
    <section id="auto-id" aria-labelledby="auto-id-title" class="scroll-mt-20 {{ $section }}">
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header id="auto-id-title" marker :eyebrow="__('home.auto_id.eyebrow')" :title="__('home.auto_id.title')" :lead="__('home.auto_id.lead')" />
            @if ($hardwareTypes !== [])
                <ul aria-label="{{ __('home.auto_id.types_label') }}" class="grid grid-cols-2 gap-2 md:grid-cols-3 lg:grid-cols-5">
                    @foreach ($hardwareTypes as $type)
                        <li class="flex">
                            <a href="{{ route('auto-id') }}#{{ $type['slug'] }}" class="flex min-h-12 w-full items-center rounded-xl border border-line bg-surface px-3 py-2 text-[0.92rem] font-medium no-underline [overflow-wrap:anywhere] hover:border-ink motion-safe:transition motion-safe:duration-150">{{ $type['name'] }}</a>
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="mt-4 flex flex-col gap-2 rounded-xl border border-line bg-surface p-4 md:flex-row md:items-center md:gap-4">
                <span class="grid size-12 shrink-0 place-items-center rounded-[10px] bg-red-soft text-red">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $directions[3]['icon'] !!}</svg>
                </span>
                <p class="font-semibold md:flex-1">{{ __('home.auto_id.service_title') }}</p>
                <a href="{{ LeadLink::to(LeadType::Consultation, 'home_auto_id_service') }}" class="inline-flex min-h-12 items-center font-semibold text-red-text underline">{{ __('home.auto_id.service_link') }}</a>
            </div>
            <div class="mt-6 grid gap-2.5 md:flex md:flex-wrap">
                <x-button :href="route('auto-id')">{{ __('home.auto_id.cta') }}</x-button>
            </div>
        </div>
    </section>

    {{-- 9. Startup teaser: project names only, no statuses until the owner confirms them --}}
    <section id="startup" aria-labelledby="startup-title" class="panel-dark scroll-mt-20 border-y border-line {{ $section }}">
        <div class="relative mx-auto max-w-[1160px] px-4">
            <x-section-header id="startup-title" marker :eyebrow="__('home.startup.eyebrow')" :title="__('home.startup.title')" :lead="__('home.startup.lead')" />
            <ul aria-label="{{ __('home.startup.layers_label') }}" class="grid gap-3 md:grid-cols-2 lg:grid-cols-4">
                @foreach ($layers as $key => $projects)
                    <li class="flex flex-col gap-2 rounded-xl border border-line bg-surface p-4">
                        <h3 class="tag">{{ __('home.startup.layers.'.$key) }}</h3>
                        <ul class="flex flex-col gap-1 font-mono text-[0.92rem]">
                            @foreach ($projects as $project)
                                <li>{{ $project }}</li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>
            <div class="mt-8 grid gap-2.5 md:flex md:flex-wrap">
                <x-button :href="LeadLink::to(LeadType::StartupPilot, 'home_startup')">{{ __('home.startup.cta') }}</x-button>
                <x-button :href="route('startup')" variant="ghost">{{ __('home.startup.more') }}</x-button>
            </div>
        </div>
    </section>

    {{-- 10. Ways to start. The "guide" card is left out: it needs an owner-approved file. --}}
    <section id="start" aria-labelledby="start-title" class="scroll-mt-20 {{ $section }}">
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header id="start-title" marker :eyebrow="__('home.start.eyebrow')" :title="__('home.start.title')" />
            <div class="grid gap-4 md:grid-cols-2">
                <x-card class="gap-3 p-5">
                    <h3>{{ __('home.start.compare_title') }}</h3>
                    <p class="text-muted">{{ __('home.start.compare_text') }}</p>
                    <div class="mt-auto grid pt-2 md:flex">
                        <x-button :href="route('solutions.index')" variant="ghost">{{ __('home.start.compare_cta') }}</x-button>
                    </div>
                </x-card>
                <x-card highlight class="gap-3 p-5">
                    <h3>{{ __('home.start.ready_title') }}</h3>
                    <p class="text-muted">{{ __('home.start.ready_text') }}</p>
                    <div class="mt-auto grid pt-2 md:flex">
                        <x-button :href="LeadLink::to(LeadType::Consultation, 'home_start')">{{ __('ui.cta.consultation') }}</x-button>
                    </div>
                </x-card>
            </div>
        </div>
    </section>

    {{-- 12. Lead form + contacts. The form carries data-hide-mobile-cta itself. --}}
    <section id="request" aria-labelledby="request-title" class="scroll-mt-20 border-t border-line {{ $section }}">
        <div class="mx-auto grid max-w-[1160px] gap-8 px-4 lg:grid-cols-[0.9fr_1.1fr] lg:content-start lg:items-start lg:gap-x-12 lg:gap-y-8">
            <x-section-header id="request-title" marker class="!mb-0" :eyebrow="__('lead_form.page.eyebrow')" :title="__('lead_form.page.heading')" :lead="__('lead_form.page.lead')" />

            <div class="lg:col-start-2 lg:row-span-2 lg:row-start-1">
                <x-lead-form />
            </div>

            <x-contacts />
        </div>
    </section>
</x-layouts.app>
