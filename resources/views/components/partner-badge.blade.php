@props(['badge'])

{{-- Partner level as stored (catalog spec §6.1). The referral level has no badge: the caller passes null. Text and colour, never colour alone. --}}
@if ($badge)
    @php
        $level = $badge['level'];
        $styles = [
            \App\Enums\PartnerLevel::OwnProduct->value => 'border-transparent bg-red-soft text-red-text',
            \App\Enums\PartnerLevel::CertifiedPartner->value => 'border-transparent bg-ok-soft text-ok-text',
            \App\Enums\PartnerLevel::Reseller->value => 'border-line text-muted',
        ];
    @endphp
    @if (isset($styles[$level->value]))
        <span {{ $attributes->class(['inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 font-mono text-[0.7rem] font-medium uppercase tracking-[0.08em]', $styles[$level->value]]) }}>
            @if ($level === \App\Enums\PartnerLevel::CertifiedPartner)
                <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m5 12 5 5L20 7"/></svg>
            @endif
            {{ $badge['label'] }}
        </span>
    @endif
@endif
