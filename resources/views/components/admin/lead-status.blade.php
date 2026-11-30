@props(['status'])

{{-- Lead status pill. "New" stands out because it needs action; final statuses are quiet. --}}
@php
    $status = $status instanceof \App\Enums\LeadStatus ? $status : \App\Enums\LeadStatus::tryFrom((string) $status);
    $styles = [
        'new' => 'border border-transparent bg-red-soft text-red-text',
        'in_progress' => 'border border-ink text-ink',
        'won' => 'border border-transparent bg-ok-soft text-ok-text',
        'lost' => 'border border-line text-muted',
        'spam' => 'border border-dashed border-line text-muted',
    ];
@endphp

@if ($status)
    <span {{ $attributes->class(['inline-flex items-center rounded-full px-2.5 py-0.5 font-mono text-[0.7rem] font-medium uppercase tracking-[0.08em]', $styles[$status->value]]) }}
          data-lead-status="{{ $status->value }}">{{ $status->label() }}</span>
@endif
