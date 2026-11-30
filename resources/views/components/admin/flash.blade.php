@props(['message' => null, 'type' => 'success'])

@if ($message)
    <x-status-message :type="$type" wire:key="flash-{{ $type }}-{{ md5($message) }}" data-admin-flash="{{ $type }}">{{ $message }}</x-status-message>
@endif
