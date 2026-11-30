@props(['chips', 'resetUrl'])

{{-- One removable chip per active value, then a text link that resets everything. Category is never a chip. --}}
<ul aria-label="{{ __('catalog.filter.active') }}" {{ $attributes->class('flex flex-wrap items-center gap-2') }}>
    @foreach ($chips as $chip)
        <li>
            <a href="{{ $chip['url'] }}" aria-label="{{ __('catalog.filter.remove', ['name' => $chip['label']]) }}"
               class="inline-flex min-h-12 items-center gap-2 rounded-full border border-line bg-surface px-3.5 font-mono text-[0.8rem] no-underline hover:border-ink motion-safe:transition-colors motion-safe:duration-150">
                {{ $chip['label'] }}
                <x-icon name="close" class="size-3.5" />
            </a>
        </li>
    @endforeach
    <li>
        <a href="{{ $resetUrl }}" class="inline-flex min-h-12 items-center px-2 text-[0.88rem] underline underline-offset-[3px] hover:text-red-text">{{ __('catalog.filter.reset') }}</a>
    </li>
</ul>
