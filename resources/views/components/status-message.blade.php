@props(['type' => 'success'])

<div role="{{ $type === 'success' ? 'status' : 'alert' }}" aria-live="{{ $type === 'success' ? 'polite' : 'assertive' }}" {{ $attributes->class([
    'rounded-[10px] border px-4 py-3 text-ink',
    'border-ok bg-ok-soft' => $type === 'success',
    'border-red bg-red-soft' => $type !== 'success',
]) }}>
    {{ $slot }}
</div>
