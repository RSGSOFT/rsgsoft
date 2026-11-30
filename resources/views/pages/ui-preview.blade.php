<x-layouts.app :title="__('ui.preview.title')">
    <section class="py-13 md:py-18">
        <div class="mx-auto max-w-[1160px] px-4">
            <x-section-header :title="__('ui.preview.title')" :lead="__('ui.preview.lead')" level="1" />
        </div>
    </section>

    @foreach (['bg' => '', 'surface' => 'band-surface bg-surface'] as $band => $bandClass)
        <section class="{{ $bandClass }} border-t border-line py-13 md:py-18">
            <div class="mx-auto flex max-w-[1160px] flex-col gap-10 px-4">
                <p class="tag">{{ __('ui.preview.band_'.$band) }}</p>

                <div class="flex flex-col gap-3">
                    <h3>{{ __('ui.preview.buttons') }}</h3>
                    <div class="grid gap-3 md:flex md:flex-wrap">
                        <x-button>{{ __('ui.preview.primary') }}</x-button>
                        <x-button variant="ghost">{{ __('ui.preview.ghost') }}</x-button>
                        <x-button :href="route('contact')">{{ __('ui.preview.as_link') }}</x-button>
                        <x-button disabled>{{ __('ui.preview.disabled') }}</x-button>
                    </div>
                    <x-button full>{{ __('ui.preview.full_width') }}</x-button>
                </div>

                <div class="flex flex-col gap-3">
                    <h3>{{ __('ui.preview.cards') }}</h3>
                    <div class="grid gap-3 md:grid-cols-2 md:gap-4">
                        <x-card>
                            <p class="tag">{{ __('ui.preview.card_default') }}</p>
                            <p class="text-muted">{{ __('ui.preview.card_text') }}</p>
                        </x-card>
                        <x-card highlight>
                            <p class="tag text-red-text">{{ __('ui.preview.card_highlight') }}</p>
                            <p class="text-muted">{{ __('ui.preview.card_text') }}</p>
                        </x-card>
                    </div>
                </div>

                <div class="flex flex-col gap-3">
                    <h3>{{ __('ui.preview.pills') }}</h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach (['idea', 'in_development', 'pilot', 'live'] as $status)
                            <x-status-pill :status="$status" />
                        @endforeach
                    </div>
                </div>

                <div class="flex flex-col gap-3">
                    <h3>{{ __('ui.preview.header') }}</h3>
                    <x-section-header :eyebrow="__('ui.preview.eyebrow')" :title="__('ui.preview.section_title')" :lead="__('ui.preview.section_lead')" />
                </div>

                <div class="flex flex-col gap-3">
                    <h3>{{ __('ui.preview.fields') }}</h3>
                    <div class="grid gap-3 md:grid-cols-2 md:gap-4">
                        <x-form.field name="preview_{{ $band }}_text" :label="__('ui.preview.field_text')" />
                        <x-form.field name="preview_{{ $band }}_select" type="select" :label="__('ui.preview.field_select')">
                            <option>{{ __('ui.preview.option_a') }}</option>
                            <option>{{ __('ui.preview.option_b') }}</option>
                        </x-form.field>
                        <x-form.field name="preview_{{ $band }}_area" type="textarea" :label="__('ui.preview.field_textarea')" />
                        <x-form.field name="preview_{{ $band }}_err" :label="__('ui.preview.field_error')" :error="__('ui.preview.field_error_text')" />
                    </div>
                </div>

                <div class="flex flex-col gap-3">
                    <h3>{{ __('ui.preview.messages') }}</h3>
                    <x-status-message>{{ __('ui.preview.message_success') }}</x-status-message>
                    <x-status-message type="error">{{ __('ui.preview.message_error') }}</x-status-message>
                </div>

                <div class="flex flex-col gap-3">
                    <h3>{{ __('ui.preview.switcher') }}</h3>
                    <div><x-lang-switcher class="w-fit" /></div>
                </div>
            </div>
        </section>
    @endforeach
</x-layouts.app>
