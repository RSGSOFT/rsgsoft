<?php

namespace App\Actions\Admin\Catalog;

use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ThumbnailGenerator;
use App\Support\Translations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Saves the image gallery (order, alt texts, new uploads, removals) and the brochure of a product.
 * Must run inside the product save transaction; file deletions are only scheduled in ProductFiles.
 * Thumbnails are written after the commit: a failed save leaves none, and resizing never holds the transaction open.
 */
class SaveProductMedia
{
    public function __construct(private ThumbnailGenerator $thumbnails) {}

    /**
     * @param  list<array{id: ?int, upload: ?UploadedFile, alt: array<string, string>}>  $images  in display order; the first is the main image
     */
    public function handle(Product $product, array $images, ?UploadedFile $brochure, bool $removeBrochure, ProductFiles $files): void
    {
        $this->saveImages($product, $images, $files);
        $this->saveBrochure($product, $brochure, $removeBrochure, $files);
    }

    /**
     * @param  list<array{id: ?int, upload: ?UploadedFile, alt: array<string, string>}>  $images
     */
    private function saveImages(Product $product, array $images, ProductFiles $files): void
    {
        $existing = ProductImage::query()->where('product_id', $product->getKey())->get()->keyBy('id');
        $newPaths = [];
        $keptIds = array_values(array_filter(array_map(fn (array $row): ?int => $row['id'], $images)));

        foreach ($existing->except($keptIds) as $removed) {
            $files->markObsolete($removed->path);
            $removed->delete();
        }

        foreach (array_values($images) as $position => $row) {
            $image = $row['id'] !== null ? $existing->get($row['id']) : null;

            if ($image === null) {
                if (! $row['upload'] instanceof UploadedFile) {
                    continue;
                }

                $image = new ProductImage;
                $image->product_id = $product->getKey();
                $image->path = $files->store($row['upload'], ProductFiles::imageDirectory($product->getKey()));
                $newPaths[] = $image->path;
            }

            Translations::apply($image, 'alt', $row['alt']);
            $image->sort_order = $position;
            $image->save();
        }

        if ($newPaths !== []) {
            DB::afterCommit(function () use ($newPaths): void {
                foreach ($newPaths as $path) {
                    $this->thumbnails->forProductImage($path);
                }
            });
        }
    }

    private function saveBrochure(Product $product, ?UploadedFile $brochure, bool $remove, ProductFiles $files): void
    {
        $old = $product->brochure;

        if ($brochure !== null) {
            $product->brochure = $files->store($brochure, ProductFiles::brochureDirectory($product->getKey()));
        } elseif ($remove) {
            $product->brochure = null;
        }

        if ($product->isDirty('brochure')) {
            $product->save();
            $files->markObsolete($old);
        }
    }
}
