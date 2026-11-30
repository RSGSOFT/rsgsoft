<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Names and URLs of the WebP copies of catalog images. File names are predictable, so no database column is needed:
 * "products/1/images/a.png" has "products/1/images/thumbs/a-480.webp", and "vendors/b.png" has "vendors/thumbs/b-360.webp".
 *
 * Views call url() and srcset(); App\Services\ThumbnailGenerator writes the files.
 */
class Thumbnail
{
    public const DISK = 'public';

    /**
     * Product image variants: width in the file name => fit box.
     *
     * @var array<int, array{0: int, 1: int}>
     */
    public const PRODUCT_VARIANTS = [
        200 => [200, 113],
        480 => [480, 270],
        800 => [800, 450],
        1280 => [1280, 720],
    ];

    /**
     * Vendor logo variant: width in the file name => fit box.
     *
     * @var array<int, array{0: int, 1: int}>
     */
    public const LOGO_VARIANTS = [
        360 => [360, 96],
    ];

    /**
     * Path of one variant on the public disk.
     */
    public static function path(string $original, int $width): string
    {
        $info = pathinfo($original);
        $directory = ($info['dirname'] ?? '.') === '.' ? '' : $info['dirname'].'/';

        return $directory.'thumbs/'.$info['filename'].'-'.$width.'.webp';
    }

    /**
     * Paths of every possible variant of a file, for deleting them together with the original.
     *
     * @return list<string>
     */
    public static function variantPaths(string $original): array
    {
        return array_map(
            fn (int $width): string => self::path($original, $width),
            [...array_keys(self::PRODUCT_VARIANTS), ...array_keys(self::LOGO_VARIANTS)],
        );
    }

    /**
     * URL of a variant, falling back to the original when the variant is missing
     * (generation failed or the backfill command has not run). Null when there is no image.
     */
    public static function url(?string $original, int $width): ?string
    {
        if ($original === null || $original === '') {
            return null;
        }

        $disk = Storage::disk(self::DISK);
        $thumbnail = self::path($original, $width);

        return $disk->url($disk->exists($thumbnail) ? $thumbnail : $original);
    }

    /**
     * A srcset value such as "…-480.webp 480w, …-800.webp 800w". Null when a variant is missing, so the view
     * renders the plain src from url() and never points the browser at a file that does not exist.
     *
     * @param  list<int>  $widths
     */
    public static function srcset(?string $original, array $widths = [480, 800]): ?string
    {
        if ($original === null || $original === '') {
            return null;
        }

        $disk = Storage::disk(self::DISK);
        $candidates = [];

        foreach ($widths as $width) {
            $thumbnail = self::path($original, $width);

            if (! $disk->exists($thumbnail)) {
                return null;
            }

            $candidates[] = $disk->url($thumbnail).' '.$width.'w';
        }

        return implode(', ', $candidates);
    }
}
