@php
    $none = '—';
    $sourceScheme = strtolower((string) parse_url($lead->source_url, PHP_URL_SCHEME));
    $sourceIsLink = in_array($sourceScheme, ['http', 'https'], true);
    $phoneHref = preg_replace('/[^\d+]/', '', $lead->phone);
    $utm = is_array($lead->utm) ? array_filter($lead->utm, fn ($value) => is_scalar($value) && (string) $value !== '') : [];
    $term = 'text-[0.82rem] text-muted';
@endphp

<div class="flex flex-col gap-6">
    <x-admin.page-header :title="__('admin.leads.edit_title', ['id' => $lead->id])" :back-href="route('admin.leads.index')" />

    @include('livewire.admin.partials.form-errors')

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] lg:items-start">
        <div class="flex min-w-0 flex-col gap-4">
            <x-card class="gap-4" data-lead-customer>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-[1.15rem]">{{ __('admin.leads.submitted') }}</h2>
                    <x-admin.lead-status :status="$lead->status" />
                </div>
                <p class="text-[0.94rem] text-muted">{{ __('admin.leads.read_only_hint') }}</p>

                <dl class="grid gap-4 md:grid-cols-2">
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <dt class="{{ $term }}">{{ __('admin.leads.type') }}</dt>
                        <dd data-lead-type="{{ $lead->type->value }}">{{ $lead->type->label() }}</dd>
                    </div>
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <dt class="{{ $term }}">{{ __('admin.leads.received_at') }}</dt>
                        <dd class="font-mono"><time datetime="{{ $lead->created_at->toIso8601String() }}">{{ $lead->created_at->format('d.m.Y H:i') }}</time></dd>
                    </div>
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <dt class="{{ $term }}">{{ __('admin.leads.name') }}</dt>
                        <dd class="break-words font-semibold">{{ $lead->name }}</dd>
                    </div>
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <dt class="{{ $term }}">{{ __('admin.leads.phone') }}</dt>
                        <dd>
                            <a href="tel:{{ $phoneHref }}" class="inline-flex min-h-12 items-center font-mono no-underline hover:text-red-text" data-lead-phone>{{ $lead->phone }}</a>
                        </dd>
                    </div>
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <dt class="{{ $term }}">{{ __('admin.leads.email') }}</dt>
                        <dd class="break-all">
                            @if ($lead->email)
                                <a href="mailto:{{ $lead->email }}" class="inline-flex min-h-12 items-center no-underline hover:text-red-text">{{ $lead->email }}</a>
                            @else
                                {{ $none }}
                            @endif
                        </dd>
                    </div>
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <dt class="{{ $term }}">{{ __('admin.leads.company') }}</dt>
                        <dd class="break-words">{{ $lead->company ?: $none }}</dd>
                    </div>
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <dt class="{{ $term }}">{{ __('admin.leads.stores_count') }}</dt>
                        <dd>{{ $lead->stores_count?->label() ?? $none }}</dd>
                    </div>
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <dt class="{{ $term }}">{{ __('admin.leads.locale') }}</dt>
                        <dd>{{ $lead->locale->label() }}</dd>
                    </div>
                    <div class="flex min-w-0 flex-col gap-0.5 md:col-span-2">
                        <dt class="{{ $term }}">{{ __('admin.leads.message') }}</dt>
                        <dd class="whitespace-pre-line break-words" data-lead-message>{{ $lead->message ?: $none }}</dd>
                    </div>
                </dl>
            </x-card>

            <x-card class="gap-4" data-lead-context>
                <h2 class="text-[1.15rem]">{{ __('admin.leads.context') }}</h2>
                <dl class="grid gap-4 md:grid-cols-2">
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <dt class="{{ $term }}">{{ __('admin.leads.product') }}</dt>
                        <dd class="break-words" data-lead-product>
                            @if ($lead->product && ! $lead->product->trashed())
                                <a href="{{ route('admin.products.edit', $lead->product) }}" class="inline-flex min-h-12 items-center no-underline hover:text-red-text">{{ $lead->product->name }}</a>
                            @elseif ($lead->product)
                                {{ $lead->product->name }} <span class="tag">{{ __('admin.leads.product_deleted') }}</span>
                            @else
                                {{ $none }}
                            @endif
                        </dd>
                    </div>
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <dt class="{{ $term }}">{{ __('admin.leads.edition') }}</dt>
                        <dd class="break-words" data-lead-edition>{{ $lead->edition?->name ?? $none }}</dd>
                    </div>
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <dt class="{{ $term }}">{{ __('admin.leads.vendor') }}</dt>
                        <dd class="break-words" data-lead-vendor>
                            @if ($lead->vendor)
                                <a href="{{ route('admin.vendors.edit', $lead->vendor) }}" class="inline-flex min-h-12 items-center no-underline hover:text-red-text">{{ $lead->vendor->name }}</a>
                            @else
                                {{ $none }}
                            @endif
                        </dd>
                    </div>
                    <div class="flex min-w-0 flex-col gap-0.5">
                        <dt class="{{ $term }}">{{ __('admin.leads.telegram') }}</dt>
                        <dd data-lead-telegram>
                            @if ($lead->telegram_sent_at)
                                <time datetime="{{ $lead->telegram_sent_at->toIso8601String() }}" class="font-mono">{{ $lead->telegram_sent_at->format('d.m.Y H:i') }}</time>
                            @else
                                {{ __('admin.leads.telegram_not_sent') }}
                            @endif
                        </dd>
                    </div>
                    <div class="flex min-w-0 flex-col gap-0.5 md:col-span-2">
                        <dt class="{{ $term }}">{{ __('admin.leads.source_url') }}</dt>
                        <dd class="break-all font-mono text-[0.88rem]" data-lead-source>
                            @if ($sourceIsLink)
                                <a href="{{ $lead->source_url }}" target="_blank" rel="noopener noreferrer nofollow" class="inline-flex min-h-12 items-center no-underline hover:text-red-text">{{ $lead->source_url }}</a>
                            @else
                                {{ $lead->source_url ?: $none }}
                            @endif
                        </dd>
                    </div>
                    <div class="flex min-w-0 flex-col gap-0.5 md:col-span-2">
                        <dt class="{{ $term }}">{{ __('admin.leads.utm') }}</dt>
                        <dd data-lead-utm>
                            @if ($utm === [])
                                {{ $none }}
                            @else
                                <ul role="list" class="flex flex-wrap gap-1.5">
                                    @foreach ($utm as $key => $value)
                                        <li class="tag break-all normal-case">{{ $key }}: {{ $value }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </dd>
                    </div>
                </dl>
            </x-card>
        </div>

        <form wire:submit="save" class="flex min-w-0 flex-col gap-4" novalidate data-lead-form>
            <x-card class="gap-4">
                <h2 class="text-[1.15rem]">{{ __('admin.leads.processing') }}</h2>

                <x-form.field name="form.status" type="select" :label="__('admin.leads.status').' * '.__('admin.common.required')" wire:model="form.status" required>
                    @foreach (\App\Enums\LeadStatus::cases() as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </x-form.field>

                <div class="flex flex-col gap-1.5">
                    <x-form.field name="form.manager_note" type="textarea" :label="__('admin.leads.manager_note')" wire:model="form.manager_note"
                                  maxlength="{{ \App\Livewire\Admin\Forms\LeadForm::NOTE_MAX }}" aria-describedby="lead-note-hint" />
                    <p id="lead-note-hint" class="text-[0.82rem] text-muted">{{ __('admin.leads.manager_note_hint') }}</p>
                </div>
            </x-card>

            <div class="flex flex-col-reverse gap-2 md:flex-row md:justify-end">
                <x-button :href="route('admin.leads.index')" variant="ghost">{{ __('admin.common.cancel') }}</x-button>
                <x-button type="submit" wire:loading.attr="disabled" wire:target="save">{{ __('admin.common.save') }}</x-button>
            </div>
        </form>
    </div>
</div>
