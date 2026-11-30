<?php

namespace App\Console\Commands;

use App\Models\ProductImage;
use App\Models\Vendor;
use App\Services\ThumbnailGenerator;
use App\Support\Thumbnail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Writes the missing WebP variants of images uploaded before thumbnails existed, or whose generation failed.
 */
class GenerateCatalogThumbnails extends Command
{
    /**
     * @var string
     */
    protected $signature = 'catalog:thumbnails {--force : Regenerate variants that already exist}';

    /**
     * @var string
     */
    protected $description = 'Generate WebP thumbnails for existing product images and vendor logos';

    private int $generated = 0;

    private int $skipped = 0;

    private int $failed = 0;

    public function handle(ThumbnailGenerator $thumbnails): int
    {
        $this->generated = $this->skipped = $this->failed = 0;

        ProductImage::query()->lazyById()->each(function (ProductImage $image) use ($thumbnails): void {
            $this->process($image->path, Thumbnail::PRODUCT_VARIANTS, fn (): bool => $thumbnails->forProductImage($image->path));
        });

        Vendor::query()->whereNotNull('logo')->lazyById()->each(function (Vendor $vendor) use ($thumbnails): void {
            $this->process($vendor->logo, Thumbnail::LOGO_VARIANTS, fn (): bool => $thumbnails->forLogo($vendor->logo));
        });

        $this->info("Generated: {$this->generated}, skipped: {$this->skipped}, failed: {$this->failed}.");

        return $this->failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param  array<int, array{0: int, 1: int}>  $variants
     * @param  callable(): bool  $generate
     */
    private function process(string $path, array $variants, callable $generate): void
    {
        if (! $this->option('force') && $this->hasAllVariants($path, $variants)) {
            $this->skipped++;

            return;
        }

        if ($generate()) {
            $this->generated++;

            return;
        }

        $this->failed++;
        $this->warn("Failed: {$path}");
    }

    /**
     * @param  array<int, array{0: int, 1: int}>  $variants
     */
    private function hasAllVariants(string $path, array $variants): bool
    {
        $disk = Storage::disk(Thumbnail::DISK);

        foreach (array_keys($variants) as $width) {
            if (! $disk->exists(Thumbnail::path($path, $width))) {
                return false;
            }
        }

        return true;
    }
}
