@props(['plans'])

{{-- Plan cards (catalog spec §5.7). 1 plan: one wide card. 2: two columns at md. 3: one column until lg, then three. 4 or more: 2 at md, 3 at lg. --}}
@php
    $count = count($plans);
@endphp
<ul @class([
    'grid gap-3 md:gap-4',
    'md:grid-cols-2' => $count === 2 || $count >= 4,
    'lg:grid-cols-3' => $count >= 3,
])>
    @foreach ($plans as $plan)
        <li class="flex">
            <x-plan-card :plan="$plan" :single="$count === 1" class="w-full" />
        </li>
    @endforeach
</ul>
