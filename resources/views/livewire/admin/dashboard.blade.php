<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-2">
        <p class="eyebrow">{{ __('admin.brand_suffix') }}</p>
        <h1 class="text-[2rem]">{{ __('admin.dashboard.heading', ['name' => auth()->user()->name]) }}</h1>
        <p class="max-w-[62ch] text-muted">{{ __('admin.dashboard.lead') }}</p>
    </div>

    <section aria-labelledby="leads-widget-title" class="flex flex-col gap-3" data-leads-widget>
        <div class="flex flex-col gap-2 md:flex-row md:items-end md:justify-between">
            <h2 id="leads-widget-title" class="text-[1.3rem]">{{ __('admin.dashboard.leads_widget') }}</h2>
            <a href="{{ route('admin.leads.index') }}" class="inline-flex min-h-12 items-center gap-1.5 self-start text-[0.94rem] no-underline hover:text-red-text md:self-auto" data-all-leads>
                {{ __('admin.dashboard.all_leads') }} <span aria-hidden="true">&rarr;</span>
            </a>
        </div>

        <div class="grid grid-cols-2 gap-3 md:gap-4">
            <x-card data-leads-today="{{ $leadSummary['today'] }}">
                <p class="tag">{{ __('admin.dashboard.leads_today') }}</p>
                <p class="font-display text-[2rem] font-bold leading-none">{{ $leadSummary['today'] }}</p>
            </x-card>
            <x-card data-leads-last-days="{{ $leadSummary['last_days'] }}">
                <p class="tag">{{ __('admin.dashboard.leads_last_days', ['days' => \App\Services\LeadStats::LAST_DAYS]) }}</p>
                <p class="font-display text-[2rem] font-bold leading-none">{{ $leadSummary['last_days'] }}</p>
            </x-card>
        </div>

        <x-card class="gap-3">
            <h3 class="tag">{{ __('admin.dashboard.leads_by_status') }}</h3>
            <ul role="list" class="grid grid-cols-2 gap-2 md:grid-cols-5">
                @foreach ($leadStatuses as $status)
                    <li>
                        <a href="{{ route('admin.leads.index', ['status' => $status->value]) }}"
                           class="flex min-h-12 items-center justify-between gap-2 rounded-[10px] border border-line px-3 no-underline hover:border-ink"
                           data-status-count="{{ $status->value }}:{{ $leadSummary['by_status'][$status->value] }}">
                            <x-admin.lead-status :status="$status" />
                            <span class="font-mono font-medium">{{ $leadSummary['by_status'][$status->value] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-card>

        <x-card class="gap-3" data-latest-leads>
            <h3 class="tag">{{ __('admin.dashboard.latest_leads') }}</h3>
            @if ($latestLeads->isEmpty())
                <p class="text-muted" data-no-leads>{{ __('admin.dashboard.no_leads') }}</p>
            @else
                <ul role="list" class="flex flex-col divide-y divide-line">
                    @foreach ($latestLeads as $lead)
                        <li wire:key="latest-lead-{{ $lead->id }}">
                            <a href="{{ route('admin.leads.edit', $lead) }}" class="flex min-h-12 flex-col gap-1 py-2.5 no-underline hover:text-red-text md:flex-row md:items-center md:gap-3" data-latest-lead="{{ $lead->id }}">
                                <span class="min-w-0 flex-1 break-words font-semibold">{{ $lead->name }}</span>
                                <span class="text-[0.94rem] text-muted">{{ $lead->type->label() }}{{ $lead->product ? ' · '.$lead->product->name : '' }}</span>
                                <span class="flex items-center gap-2">
                                    <x-admin.lead-status :status="$lead->status" />
                                    <time datetime="{{ $lead->created_at->toIso8601String() }}" class="font-mono text-[0.78rem] text-muted">{{ $lead->created_at->format('d.m.Y H:i') }}</time>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </section>
</div>
