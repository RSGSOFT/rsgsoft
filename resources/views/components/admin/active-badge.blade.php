@props(['active'])

<span @class([
    'inline-flex items-center rounded-full px-2.5 py-0.5 font-mono text-[0.7rem] font-medium uppercase tracking-[0.08em]',
    'bg-ok-soft text-ok-text' => $active,
    'border border-line text-muted' => ! $active,
])>{{ $active ? __('admin.common.active') : __('admin.common.inactive') }}</span>
