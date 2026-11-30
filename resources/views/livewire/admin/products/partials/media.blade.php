@php
    $imageError = $errors->first('form.newImages.*') ?: $errors->first('form.newImages') ?: $errors->first('form.images');
    $imageCount = count($form->images);
@endphp

<x-card class="gap-4" data-product-images>
    <h2 class="text-[1.15rem]">{{ __('admin.products.images') }}</h2>
    <p class="text-[0.82rem] text-muted">{{ __('admin.products.images_hint', ['max' => \App\Livewire\Admin\Forms\ProductForm::IMAGES_MAX]) }}</p>

    @if ($imageCount === 0)
        <p class="text-muted" data-no-images>{{ __('admin.products.no_images') }}</p>
    @else
        <ul role="list" class="flex flex-col gap-3">
            @foreach ($form->images as $index => $image)
                @php
                    $imagePath = 'form.images.'.$index;
                    $savedPath = ! empty($image['id']) ? ($imagePaths[$image['id']] ?? null) : null;
                    $upload = $image['upload'] ?? null;
                    $uploadError = $errors->first($imagePath.'.upload');
                @endphp
                <li class="flex min-w-0 flex-col gap-3 rounded-xl border p-3 md:flex-row md:items-start {{ $uploadError ? 'border-red' : 'border-line' }}"
                    wire:key="image-{{ $image['key'] ?? $index }}" data-image-row="{{ $index }}">
                    <figure class="flex shrink-0 flex-col gap-1.5">
                        @if ($savedPath)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($savedPath) }}" alt="" class="h-28 w-full rounded-[10px] border border-line bg-bg object-contain md:w-40" data-saved-image>
                        @elseif (\App\Livewire\Admin\Forms\ProductForm::canPreview($upload))
                            <img src="{{ $upload->temporaryUrl() }}" alt="" class="h-28 w-full rounded-[10px] border border-line bg-bg object-contain md:w-40" data-new-image>
                        @endif
                        <figcaption class="flex flex-wrap gap-1.5 text-[0.82rem] text-muted">
                            @if ($index === 0)
                                <span class="tag text-red-text" data-main-image>{{ __('admin.products.main_image') }}</span>
                            @endif
                            @if (! $savedPath)
                                <span>{{ __('admin.products.new_image') }}</span>
                            @endif
                        </figcaption>
                    </figure>

                    <div class="flex min-w-0 flex-1 flex-col gap-3">
                        <x-admin.locale-tabs :prefix="$imagePath" :fields="[
                            ['key' => 'alt', 'label' => __('admin.products.image_alt')],
                        ]" />
                        @if ($uploadError)
                            <p class="text-[0.88rem] text-red-text">{{ $uploadError }}</p>
                        @endif
                        <div class="grid grid-cols-3 gap-2 md:flex md:justify-end">
                            <x-button variant="ghost" class="px-3" wire:click="moveImage({{ $index }}, -1)" :disabled="$index === 0" aria-label="{{ __('admin.products.move_up') }}" data-image-up>
                                <span aria-hidden="true">&uarr;</span> <span class="hidden md:inline">{{ __('admin.products.move_up') }}</span>
                            </x-button>
                            <x-button variant="ghost" class="px-3" wire:click="moveImage({{ $index }}, 1)" :disabled="$index === $imageCount - 1" aria-label="{{ __('admin.products.move_down') }}" data-image-down>
                                <span aria-hidden="true">&darr;</span> <span class="hidden md:inline">{{ __('admin.products.move_down') }}</span>
                            </x-button>
                            <x-button variant="ghost" class="px-3 text-red-text hover:border-red" wire:click="removeImage({{ $index }})" data-image-remove>{{ __('admin.products.remove') }}</x-button>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="flex flex-col gap-1.5">
        <label for="product-images" class="text-[0.88rem] text-muted">{{ __('admin.products.upload_images') }}</label>
        <input id="product-images" type="file" multiple wire:model="form.newImages" accept="image/png,image/jpeg,image/webp"
               @if ($imageError) aria-invalid="true" aria-describedby="product-images-error" @endif
               class="min-h-12 w-full rounded-[10px] border border-line bg-surface px-3.5 py-2.5 text-ink file:mr-3 file:rounded-md file:border-0 file:bg-red-soft file:px-3 file:py-1.5 file:text-red-text">
        <p class="text-[0.82rem] text-muted">{{ __('admin.products.image_rules', ['size' => \App\Livewire\Admin\Forms\ProductForm::IMAGE_MAX_KB / 1024]) }}</p>
        <p class="text-[0.82rem] text-muted" wire:loading wire:target="form.newImages">{{ __('admin.products.uploading') }}</p>
        @if ($imageError)
            <p id="product-images-error" class="text-[0.88rem] text-red-text" data-images-error>{{ $imageError }}</p>
        @endif
    </div>
</x-card>

<x-card class="gap-4" data-product-brochure>
    <h2 class="text-[1.15rem]">{{ __('admin.products.brochure') }}</h2>

    @if ($form->brochureUpload)
        <p data-new-brochure>{{ __('admin.products.new_brochure', ['name' => $form->brochureUpload->getClientOriginalName()]) }}</p>
    @elseif ($product?->brochure && ! $form->removeBrochure)
        <p data-current-brochure>
            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->brochure) }}" target="_blank" rel="noopener" class="text-red-text">{{ __('admin.products.open_brochure') }}</a>
        </p>
    @else
        <p class="text-muted">{{ $form->removeBrochure ? __('admin.products.brochure_will_be_removed') : __('admin.products.no_brochure') }}</p>
    @endif

    <div class="flex flex-col gap-1.5">
        <label for="product-brochure" class="text-[0.88rem] text-muted">{{ __('admin.products.brochure_upload') }}</label>
        <input id="product-brochure" type="file" wire:model="form.brochureUpload" accept="application/pdf,.pdf"
               @error('form.brochureUpload') aria-invalid="true" aria-describedby="product-brochure-error" @enderror
               class="min-h-12 w-full rounded-[10px] border border-line bg-surface px-3.5 py-2.5 text-ink file:mr-3 file:rounded-md file:border-0 file:bg-red-soft file:px-3 file:py-1.5 file:text-red-text">
        <p class="text-[0.82rem] text-muted">{{ __('admin.products.brochure_hint', ['size' => \App\Livewire\Admin\Forms\ProductForm::BROCHURE_MAX_KB / 1024]) }}</p>
        @error('form.brochureUpload')
            <p id="product-brochure-error" class="text-[0.88rem] text-red-text">{{ $message }}</p>
        @enderror
    </div>

    @if (($product?->brochure && ! $form->removeBrochure) || $form->brochureUpload)
        <x-button variant="ghost" class="self-start" wire:click="removeBrochure" data-remove-brochure>{{ __('admin.products.remove_brochure') }}</x-button>
    @endif
</x-card>
