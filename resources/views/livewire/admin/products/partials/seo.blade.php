<x-card class="gap-4">
    <h2 class="text-[1.15rem]">{{ __('admin.products.tab_seo') }}</h2>
    <p class="text-[0.82rem] text-muted">{{ __('admin.products.seo_hint') }}</p>
    <x-admin.locale-tabs :fields="[
        ['key' => 'meta_title', 'label' => __('admin.products.meta_title')],
        ['key' => 'meta_description', 'label' => __('admin.products.meta_description'), 'type' => 'textarea'],
    ]" />
</x-card>
