<?php

namespace App\Actions\Admin\Catalog;

use App\Support\Thumbnail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Tracks file changes during one product save: new files are removed again if the
 * save fails, replaced or removed files are deleted only after the save succeeded, with their thumbnails.
 */
class ProductFiles
{
    public const DISK = 'public';

    /**
     * @var list<string>
     */
    private array $stored = [];

    /**
     * @var list<string>
     */
    private array $obsolete = [];

    public static function imageDirectory(int $productId): string
    {
        return 'products/'.$productId.'/images';
    }

    public static function brochureDirectory(int $productId): string
    {
        return 'products/'.$productId.'/brochure';
    }

    public function store(UploadedFile $file, string $directory): string
    {
        $path = $file->store($directory, self::DISK);

        if (! is_string($path)) {
            throw new RuntimeException('Could not store the uploaded file.');
        }

        $this->stored[] = $path;

        return $path;
    }

    public function markObsolete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            $this->obsolete[] = $path;
        }
    }

    /**
     * Call when the save failed: removes the files written during it.
     */
    public function discardStored(): void
    {
        if ($this->stored !== []) {
            Storage::disk(self::DISK)->delete($this->stored);
        }

        $this->stored = [];
    }

    /**
     * Call after the save succeeded: removes replaced and removed files.
     */
    public function deleteObsolete(): void
    {
        foreach (array_diff($this->obsolete, $this->stored) as $path) {
            Storage::disk(self::DISK)->delete([$path, ...Thumbnail::variantPaths($path)]);
        }

        $this->obsolete = [];
    }
}
