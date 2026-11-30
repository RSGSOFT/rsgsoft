<div class="flex flex-col gap-1">
    <h2 class="text-[1.4rem]">{{ __('admin.products.tab_features') }}</h2>
    <p class="max-w-[62ch] text-muted">{{ __('admin.products.features_hint') }}</p>
</div>

@if ($errors->first('form.features'))
    <p class="text-[0.88rem] text-red-text">{{ $errors->first('form.features') }}</p>
@endif

@forelse ($featureGroups as $group)
    @php
        $groupFeatures = $group->features;
        $setCount = $groupFeatures->filter(fn ($feature) => ($form->features[$feature->id]['value'] ?? '') !== '')->count();
        $groupHasErrors = $groupFeatures->contains(fn ($feature) => collect($errors->keys())->contains(fn (string $key) => str_starts_with($key, 'form.features.'.$feature->id.'.')));
    @endphp

    <details wire:key="feature-group-{{ $group->id }}" wire:ignore.self @if ($loop->first || $groupHasErrors) open @endif
             class="group rounded-xl border bg-surface {{ $groupHasErrors ? 'border-red' : 'border-line' }}" data-feature-group="{{ $group->id }}">
        <summary class="flex min-h-12 cursor-pointer list-none flex-wrap items-center gap-x-3 gap-y-1 p-4 [&::-webkit-details-marker]:hidden">
            <span class="min-w-0 break-words font-semibold">{{ $group->name }}</span>
            <span class="tag" data-feature-group-count>{{ __('admin.products.features_set', ['set' => $setCount, 'total' => $groupFeatures->count()]) }}</span>
            <span class="ml-auto text-muted motion-safe:transition-transform group-open:rotate-180" aria-hidden="true">&#9662;</span>
        </summary>

        @if ($groupFeatures->isEmpty())
            <p class="border-t border-line p-4 text-muted">{{ __('admin.products.group_has_no_features') }}</p>
        @else
            <ul role="list" class="flex flex-col divide-y divide-line border-t border-line">
                @foreach ($groupFeatures as $feature)
                    @php
                        $featurePath = 'form.features.'.$feature->id;
                        $hasValue = ($form->features[$feature->id]['value'] ?? '') !== '';
                        $noteFilled = collect($form->features[$feature->id]['note'] ?? [])->contains(fn ($text) => trim((string) $text) !== '');
                    @endphp
                    <li class="flex min-w-0 flex-col gap-3 p-4" wire:key="feature-row-{{ $feature->id }}" data-feature-row="{{ $feature->id }}">
                        <div class="flex min-w-0 flex-col gap-3 md:grid md:grid-cols-[minmax(0,1fr)_15rem] md:items-end">
                            <div class="flex min-w-0 flex-col gap-0.5">
                                <span class="break-words font-medium">{{ $feature->name }}</span>
                                @if (filled($feature->description))
                                    <span class="break-words text-[0.88rem] text-muted">{{ $feature->description }}</span>
                                @endif
                            </div>
                            <x-form.field :name="$featurePath.'.value'" type="select" :label="__('admin.products.feature_value')" wire:model.live="{{ $featurePath }}.value">
                                <option value="">{{ __('admin.products.value_unknown') }}</option>
                                @foreach (\App\Enums\FeatureValue::cases() as $case)
                                    <option value="{{ $case->value }}">{{ $case->label() }}</option>
                                @endforeach
                            </x-form.field>
                        </div>

                        @if ($hasValue)
                            <details wire:ignore.self @if ($noteFilled) open @endif class="rounded-[10px] border border-line" data-feature-note="{{ $feature->id }}">
                                <summary class="flex min-h-12 cursor-pointer items-center px-3.5 text-[0.88rem] text-muted">{{ __('admin.products.note_optional') }}</summary>
                                <div class="border-t border-line p-3.5">
                                    <x-admin.locale-tabs :prefix="$featurePath" :fields="[
                                        ['key' => 'note', 'label' => __('admin.products.note')],
                                    ]" />
                                </div>
                            </details>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </details>
@empty
    <x-card data-no-feature-groups>
        <p class="text-muted">{{ __('admin.products.no_feature_groups') }}</p>
        <a href="{{ route('admin.feature-groups.index') }}" class="self-start text-red-text">{{ __('admin.nav.feature_groups') }}</a>
    </x-card>
@endforelse
