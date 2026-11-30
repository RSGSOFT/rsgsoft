<?php

namespace App\Services;

use App\Support\Thumbnail;
use GdImage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Writes the WebP variants of catalog images with PHP GD: fit inside the box, never crop, never upscale, alpha kept.
 * All variants are always written, capped at the source size, so their names stay predictable (App\Support\Thumbnail).
 *
 * A failure never reaches the caller: it logs a warning and the site keeps using the original.
 */
class ThumbnailGenerator
{
    private const PRODUCT_QUALITY = 80;

    private const LOGO_QUALITY = 90;

    /**
     * Rough memory GD needs per source pixel. Checked up front, because running out of memory can't be caught.
     */
    private const BYTES_PER_PIXEL = 5;

    private const MAX_PIXELS = 40_000_000;

    public function forProductImage(string $path): bool
    {
        return $this->generate($path, Thumbnail::PRODUCT_VARIANTS, self::PRODUCT_QUALITY);
    }

    public function forLogo(string $path): bool
    {
        return $this->generate($path, Thumbnail::LOGO_VARIANTS, self::LOGO_QUALITY);
    }

    /**
     * @param  array<int, array{0: int, 1: int}>  $variants
     */
    private function generate(string $path, array $variants, int $quality): bool
    {
        try {
            $this->write($path, $variants, $quality);

            return true;
        } catch (Throwable $exception) {
            Log::warning('Could not generate thumbnails; the original image stays in use.', [
                'path' => $path,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * @param  array<int, array{0: int, 1: int}>  $variants
     */
    private function write(string $path, array $variants, int $quality): void
    {
        if (! function_exists('imagewebp')) {
            throw new RuntimeException('GD has no WebP support.');
        }

        $disk = Storage::disk(Thumbnail::DISK);
        $contents = $disk->get($path);

        if ($contents === null) {
            throw new RuntimeException('The original file is missing.');
        }

        $size = getimagesizefromstring($contents);

        if ($size === false) {
            throw new RuntimeException('The file is not a readable image.');
        }

        $this->assertEnoughMemory($size[0], $size[1]);

        $source = imagecreatefromstring($contents);

        if ($source === false) {
            throw new RuntimeException('GD could not decode the image.');
        }

        imagepalettetotruecolor($source);
        imagealphablending($source, false);
        imagesavealpha($source, true);

        foreach ($variants as $width => [$boxWidth, $boxHeight]) {
            $encoded = $this->encode($this->fit($source, $boxWidth, $boxHeight), $quality);

            if (! $disk->put(Thumbnail::path($path, $width), $encoded)) {
                throw new RuntimeException('The thumbnail could not be written.');
            }
        }
    }

    private function assertEnoughMemory(int $width, int $height): void
    {
        if ($width * $height > self::MAX_PIXELS) {
            throw new RuntimeException("The image has too many pixels to resize ({$width}x{$height}).");
        }

        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        if ($limit > 0 && memory_get_usage() + $width * $height * self::BYTES_PER_PIXEL > $limit) {
            throw new RuntimeException("The image is too large to resize ({$width}x{$height}).");
        }
    }

    private function fit(GdImage $source, int $boxWidth, int $boxHeight): GdImage
    {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $scale = min(1, $boxWidth / $sourceWidth, $boxHeight / $sourceHeight);
        $width = max(1, (int) round($sourceWidth * $scale));
        $height = max(1, (int) round($sourceHeight * $scale));

        $target = imagecreatetruecolor($width, $height);

        if ($target === false) {
            throw new RuntimeException('GD could not create the target image.');
        }

        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagefill($target, 0, 0, (int) imagecolorallocatealpha($target, 0, 0, 0, 127));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight);

        return $target;
    }

    private function encode(GdImage $image, int $quality): string
    {
        ob_start();

        try {
            $written = imagewebp($image, null, $quality);
        } finally {
            $encoded = (string) ob_get_clean();
        }

        if (! $written || $encoded === '') {
            throw new RuntimeException('GD could not encode the image as WebP.');
        }

        return $encoded;
    }
}
