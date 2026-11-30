<?php

namespace App\Actions\Admin\Catalog;

use App\Actions\Admin\Catalog\Concerns\FillsCatalogRecord;
use App\Models\Vendor;
use App\Services\CatalogCache;
use App\Services\ThumbnailGenerator;
use App\Support\Thumbnail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SaveVendor
{
    use FillsCatalogRecord;

    public const LOGO_DIRECTORY = 'vendors';

    public function __construct(
        private CatalogCache $catalogCache,
        private ThumbnailGenerator $thumbnails,
    ) {}

    /**
     * Create or update a vendor. A new logo replaces the old file, which is deleted after a successful save.
     *
     * @param  array<string, mixed>  $data  validated form data
     */
    public function handle(?Vendor $vendor, array $data, ?UploadedFile $logo = null, bool $removeLogo = false): Vendor
    {
        $vendor ??= new Vendor;
        $oldLogo = $vendor->logo;

        $this->fillRecord($vendor, $data);

        $newLogo = $logo?->store(self::LOGO_DIRECTORY, 'public');

        if (is_string($newLogo)) {
            $vendor->logo = $newLogo;
        } elseif ($removeLogo) {
            $vendor->logo = null;
        }

        try {
            $vendor->save();
        } catch (Throwable $exception) {
            if (is_string($newLogo)) {
                Storage::disk('public')->delete($newLogo);
            }

            throw $exception;
        }

        if (is_string($newLogo)) {
            $this->thumbnails->forLogo($newLogo);
        }

        if ($oldLogo !== null && $oldLogo !== $vendor->logo) {
            Storage::disk('public')->delete([$oldLogo, ...Thumbnail::variantPaths($oldLogo)]);
        }

        $this->catalogCache->invalidate();

        return $vendor;
    }
}
