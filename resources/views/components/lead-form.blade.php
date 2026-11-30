@props(['context' => null])

{{-- Lead form (home.md §4.12). A plain POST form that works without JS; resources/js/lead-form.js only adds the consent gate and the sending state.
     $context: App\Support\LeadContext|null. Server-side messages come from $errors, so the form is novalidate. --}}
@php
    $type = $context?->type;
    $product = $context?->product;
    $edition = $context?->edition;
    $vendor = $context?->vendor ?? $product?->vendor;
    $typeValue = $type?->value ?? 'contact';

    $subject = null;
    if ($product) {
        $subject = $product->name.($edition ? ' ('.$edition->name.')' : '');
        $subject .= $vendor ? ' — '.$vendor->name : '';
    } elseif ($vendor) {
        $subject = $vendor->name;
    }

    $interests = ['software', 'development', 'auto_id', 'support', 'startup_pilot'];
    $fieldOrder = ['name', 'phone', 'company', 'email', 'stores_count', 'interest', 'message', 'consent'];
    $fieldErrors = collect($fieldOrder)->filter(fn ($key) => $errors->has($key))->values();
    $hiddenErrors = collect(['type', 'source', 'product_id', 'edition_id', 'vendor_id'])->contains(fn ($key) => $errors->has($key));
    $sent = session('lead_sent') === true;
    $contacts = app(\App\Services\SiteContacts::class);
    $consentError = $errors->first('consent');
    $moreOpen = collect(['company', 'email', 'stores_count', 'interest'])->contains(fn ($key) => filled(old($key)) || $errors->has($key));
    $attributeName = __('leads.attributes.name');
    $attributePhone = __('leads.attributes.phone');
@endphp

<div id="lead-form" data-hide-mobile-cta data-lead-root class="scroll-mt-20 rounded-xl border border-line bg-surface p-5 md:p-7">
    @if ($sent)
        <x-status-message type="success" tabindex="-1" data-lead-success class="flex flex-col gap-2">
            <h2 class="text-[1.25rem] md:text-[1.5rem]">{{ __('lead_form.success.title') }}</h2>
            <p>{{ $contacts->responseTime() ? __('lead_form.success.next', ['time' => $contacts->responseTime()]) : __('lead_form.success.next_soon') }}</p>
            @if ($contacts->telegramLabel())
                <p>{{ __('lead_form.success.telegram', ['contact' => $contacts->telegramLabel()]) }}</p>
            @endif
        </x-status-message>
    @else
        <h2 id="lead-form-title" class="text-[1.4rem] md:text-[1.65rem]">{{ __('lead_form.heading.'.$typeValue) }}</h2>

        @if ($subject)
            <p class="mt-2 text-muted">{{ __('lead_form.about', ['subject' => $subject]) }}</p>
        @endif

        <form method="post" action="{{ route('leads.store') }}" novalidate data-lead-form aria-labelledby="lead-form-title" class="relative mt-5 flex flex-col gap-4"
              data-error-name-required="{{ __('leads.validation.required', ['attribute' => $attributeName]) }}"
              data-error-name-min="{{ __('leads.validation.min', ['attribute' => $attributeName, 'min' => 2]) }}"
              data-error-phone-required="{{ __('leads.validation.required', ['attribute' => $attributePhone]) }}"
              data-error-phone-digits="{{ __('leads.validation.phone_digits', ['min' => 9, 'max' => 15]) }}"
              data-error-email="{{ __('leads.validation.email') }}">
            @csrf

            @if ($hiddenErrors)
                <x-status-message type="error" data-lead-hidden-error>{{ __('lead_form.errors.context') }}</x-status-message>
            @endif

            @if ($fieldErrors->count() >= 2)
                <x-status-message type="error" data-lead-summary>
                    <p class="font-semibold">{{ __('lead_form.errors.summary_title') }}</p>
                    <ul class="mt-1 flex flex-col">
                        @foreach ($fieldErrors as $key)
                            <li><a href="#lead-{{ str_replace('_', '-', $key) }}" class="inline-flex min-h-12 items-center text-red-text underline">{{ $errors->first($key) }}</a></li>
                        @endforeach
                    </ul>
                </x-status-message>
            @endif

            <input type="hidden" name="type" value="{{ $typeValue }}">
            @if ($context?->source)
                <input type="hidden" name="source" value="{{ $context->source }}">
            @endif
            @if ($product)
                <input type="hidden" name="product_id" value="{{ $product->id }}">
            @endif
            @if ($edition)
                <input type="hidden" name="edition_id" value="{{ $edition->id }}">
            @endif
            @if ($vendor)
                <input type="hidden" name="vendor_id" value="{{ $vendor->id }}">
            @endif

            {{-- Honeypot: off-screen (not display:none), skipped by keyboard and assistive tech. --}}
            <div aria-hidden="true" class="pointer-events-none absolute -left-[9999px] top-auto size-px overflow-hidden">
                <input type="text" name="website" value="" tabindex="-1" autocomplete="off">
            </div>

            <p class="text-[0.88rem] text-muted">{{ __('lead_form.required_note') }}</p>

            <div class="grid gap-4 md:grid-cols-2">
                <x-form.field id="lead-name" name="name" :label="__('lead_form.fields.name').' *'" autocomplete="name" required aria-required="true" />
                <x-form.field id="lead-phone" name="phone" type="tel" :label="__('lead_form.fields.phone').' *'" inputmode="tel" autocomplete="tel" :placeholder="__('lead_form.fields.phone_placeholder')" required aria-required="true" />
            </div>

            <x-form.field id="lead-message" name="message" type="textarea" :label="__('lead_form.fields.message')" maxlength="1500" />

            {{-- Optional fields stay collapsed so the form reads as short; opened when they hold a value or an error. --}}
            <details data-lead-more @if ($moreOpen) open @endif class="rounded-[10px] border border-line">
                <summary class="flex min-h-12 cursor-pointer items-center px-3.5 font-medium">{{ __('lead_form.fields.more') }}</summary>
                <div class="grid gap-4 px-3.5 pb-4 pt-1 md:grid-cols-2">
                    <x-form.field id="lead-company" name="company" :label="__('lead_form.fields.company')" autocomplete="organization" />
                    <x-form.field id="lead-email" name="email" type="email" :label="__('lead_form.fields.email')" autocomplete="email" inputmode="email" />
                    <x-form.field id="lead-stores-count" name="stores_count" type="select" :label="__('lead_form.fields.stores_count')">
                        <option value="">{{ __('lead_form.fields.choose') }}</option>
                        @foreach (\App\Enums\StoresCount::cases() as $case)
                            <option value="{{ $case->value }}" @selected((string) old('stores_count') === $case->value)>{{ $case->label() }}</option>
                        @endforeach
                    </x-form.field>
                    @unless ($type)
                        <x-form.field id="lead-interest" name="interest" type="select" :label="__('lead_form.fields.interest')">
                            <option value="">{{ __('lead_form.fields.choose') }}</option>
                            @foreach ($interests as $interest)
                                <option value="{{ $interest }}" @selected(old('interest') === $interest)>{{ __('lead_form.interest.'.$interest) }}</option>
                            @endforeach
                        </x-form.field>
                    @endunless
                </div>
            </details>

            <div class="flex flex-col gap-1.5">
                <label for="lead-consent" class="flex min-h-12 cursor-pointer items-start gap-3 py-2">
                    <input id="lead-consent" type="checkbox" name="consent" value="1" class="check mt-0.5" required aria-required="true" data-lead-consent
                           @checked(old('consent')) @if ($consentError) aria-invalid="true" aria-describedby="lead-consent-error" @endif>
                    <span>
                        {{ __('lead_form.consent.label') }}@if ($contacts->hasPrivacyPolicy()) (<a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="text-red-text" data-privacy-link>{{ __('lead_form.consent.privacy_link') }}<span class="sr-only"> {{ __('catalog.a11y.new_tab') }}</span></a>)@endif
                    </span>
                </label>
                @if ($consentError)
                    <p id="lead-consent-error" class="text-[0.88rem] text-red-text">{{ $consentError }}</p>
                @endif
            </div>

            <div class="flex flex-col gap-2">
                <x-button type="submit" full data-lead-submit data-sending-label="{{ __('lead_form.sending') }}" aria-describedby="lead-consent-hint">
                    <svg data-lead-spinner hidden class="size-4 shrink-0 motion-safe:animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M12 3a9 9 0 1 0 9 9"/></svg>
                    <span data-lead-label>{{ __('lead_form.submit') }}</span>
                </x-button>
                <p id="lead-consent-hint" data-lead-hint hidden class="text-[0.88rem] text-muted">{{ __('lead_form.consent.hint') }}</p>
            </div>
        </form>
    @endif
</div>
