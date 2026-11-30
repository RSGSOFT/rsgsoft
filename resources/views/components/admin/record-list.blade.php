@props(['cols', 'headers' => [], 'empty' => false, 'emptyHint' => null])

{{--
    Responsive record list: cards on phones and tablets, table-like rows from lg.
    $cols is the lg grid template (a full Tailwind class), shared with x-admin.record-row.
--}}
@if ($empty)
    <x-card class="items-start" data-list-empty>
        <p class="font-semibold">{{ __('admin.common.empty') }}</p>
        <p class="text-muted">{{ $emptyHint ?? __('admin.common.empty_hint') }}</p>
    </x-card>
@else
    <div class="lg:overflow-hidden lg:rounded-xl lg:border lg:border-line lg:bg-surface">
        <div class="hidden gap-4 border-b border-line px-5 py-3 lg:grid {{ $cols }}" aria-hidden="true">
            @foreach ($headers as $header)
                <span @class(['tag', 'text-right' => $loop->last])>{{ $header }}</span>
            @endforeach
        </div>
        <ul role="list" class="flex flex-col gap-3 lg:gap-0 lg:divide-y lg:divide-line">
            {{ $slot }}
        </ul>
    </div>
@endif
