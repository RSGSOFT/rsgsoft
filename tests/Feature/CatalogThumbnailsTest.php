<?php

namespace Tests\Feature;

use App\Actions\Admin\Catalog\DeleteCatalogRecord;
use App\Actions\Admin\Catalog\ProductFiles;
use App\Actions\Admin\Catalog\SaveProductMedia;
use App\Actions\Admin\Catalog\SaveVendor;
use App\Enums\Market;
use App\Enums\PartnerLevel;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Vendor;
use App\Services\ThumbnailGenerator;
use App\Support\Thumbnail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class CatalogThumbnailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    /**
     * PNG bytes. A transparent image has fully transparent corners and an opaque centre.
     */
    private function png(int $width, int $height, bool $transparent = false): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 200, 30, 30, $transparent ? 127 : 0));

        if ($transparent) {
            imagefilledrectangle(
                $image,
                (int) ($width * 0.25),
                (int) ($height * 0.25),
                (int) ($width * 0.75),
                (int) ($height * 0.75),
                imagecolorallocatealpha($image, 30, 30, 200, 0),
            );
        }

        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    private function storePng(string $path, int $width, int $height, bool $transparent = false): string
    {
        Storage::disk('public')->put($path, $this->png($width, $height, $transparent));

        return $path;
    }

    /**
     * @return array{0: int, 1: int, mime: string}
     */
    private function sizeOf(string $path): array
    {
        return getimagesizefromstring((string) Storage::disk('public')->get($path));
    }

    /**
     * @return array{id: null, upload: UploadedFile, alt: array<string, string>}
     */
    private function uploadRow(UploadedFile $file): array
    {
        return ['id' => null, 'upload' => $file, 'alt' => []];
    }

    public function test_path_follows_the_naming_rule(): void
    {
        $this->assertSame('products/5/images/thumbs/abc-480.webp', Thumbnail::path('products/5/images/abc.png', 480));
        $this->assertSame('vendors/thumbs/logo-360.webp', Thumbnail::path('vendors/logo.png', 360));
    }

    public function test_generates_all_variants_fitted_inside_their_box(): void
    {
        $path = $this->storePng('products/1/images/wide.png', 1437, 738);

        $this->assertTrue(app(ThumbnailGenerator::class)->forProductImage($path));

        $this->assertSame([200, 103, 'image/webp'], [...array_slice($this->sizeOf(Thumbnail::path($path, 200)), 0, 2), $this->sizeOf(Thumbnail::path($path, 200))['mime']]);
        $this->assertSame([480, 247], array_slice($this->sizeOf(Thumbnail::path($path, 480)), 0, 2));
        $this->assertSame([800, 411], array_slice($this->sizeOf(Thumbnail::path($path, 800)), 0, 2));
        $this->assertSame([1280, 657], array_slice($this->sizeOf(Thumbnail::path($path, 1280)), 0, 2));
    }

    public function test_tall_images_are_limited_by_height_and_not_cropped(): void
    {
        $path = $this->storePng('products/1/images/tall.png', 600, 900);

        app(ThumbnailGenerator::class)->forProductImage($path);

        $this->assertSame([180, 270], array_slice($this->sizeOf(Thumbnail::path($path, 480)), 0, 2));
    }

    public function test_small_images_are_never_upscaled_and_still_get_every_file(): void
    {
        $path = $this->storePng('products/1/images/small.png', 458, 298);

        app(ThumbnailGenerator::class)->forProductImage($path);

        $this->assertSame([174, 113], array_slice($this->sizeOf(Thumbnail::path($path, 200)), 0, 2));
        $this->assertSame([415, 270], array_slice($this->sizeOf(Thumbnail::path($path, 480)), 0, 2));
        $this->assertSame([458, 298], array_slice($this->sizeOf(Thumbnail::path($path, 800)), 0, 2));
        $this->assertSame([458, 298], array_slice($this->sizeOf(Thumbnail::path($path, 1280)), 0, 2));
    }

    public function test_transparency_survives(): void
    {
        $path = $this->storePng('products/1/images/clear.png', 400, 200, transparent: true);

        app(ThumbnailGenerator::class)->forProductImage($path);

        $image = imagecreatefromstring((string) Storage::disk('public')->get(Thumbnail::path($path, 200)));

        $this->assertSame(127, (imagecolorat($image, 1, 1) >> 24) & 0x7F);
        $this->assertSame(0, (imagecolorat($image, (int) (imagesx($image) / 2), (int) (imagesy($image) / 2)) >> 24) & 0x7F);
    }

    public function test_palette_png_with_transparency_is_kept(): void
    {
        $palette = imagecreate(300, 150);
        $clear = imagecolorallocate($palette, 255, 255, 255);
        imagecolortransparent($palette, $clear);
        ob_start();
        imagepng($palette);
        Storage::disk('public')->put('products/1/images/palette.png', (string) ob_get_clean());

        $this->assertTrue(app(ThumbnailGenerator::class)->forProductImage('products/1/images/palette.png'));

        $image = imagecreatefromstring((string) Storage::disk('public')->get(Thumbnail::path('products/1/images/palette.png', 200)));

        $this->assertSame(127, (imagecolorat($image, 5, 5) >> 24) & 0x7F);
    }

    public function test_logo_variant_fits_its_own_box(): void
    {
        $path = $this->storePng('vendors/logo.png', 1000, 400);

        $this->assertTrue(app(ThumbnailGenerator::class)->forLogo($path));

        $this->assertSame([240, 96], array_slice($this->sizeOf(Thumbnail::path($path, 360)), 0, 2));
        $this->assertFalse(Storage::disk('public')->exists(Thumbnail::path($path, 200)));
    }

    public function test_failure_logs_a_warning_and_keeps_the_original(): void
    {
        Storage::disk('public')->put('products/1/images/broken.png', 'not an image');
        Log::spy();

        $this->assertFalse(app(ThumbnailGenerator::class)->forProductImage('products/1/images/broken.png'));
        $this->assertFalse(app(ThumbnailGenerator::class)->forProductImage('products/1/images/missing.png'));

        Log::shouldHaveReceived('warning')->twice();
        Storage::disk('public')->assertExists('products/1/images/broken.png');
        $this->assertSame(['products/1/images/broken.png'], Storage::disk('public')->allFiles());
    }

    public function test_image_over_the_pixel_cap_is_skipped_and_keeps_the_original(): void
    {
        Log::spy();
        $header = hex2bin('89504e470d0a1a0a').pack('N', 13).'IHDR'.pack('NN', 20000, 20000).hex2bin('0802000000').pack('N', 0);
        Storage::disk('public')->put('products/1/images/huge.png', $header);

        $this->assertFalse(app(ThumbnailGenerator::class)->forProductImage('products/1/images/huge.png'));
        Storage::disk('public')->assertExists('products/1/images/huge.png');
    }

    public function test_upload_writes_variants_after_the_save(): void
    {
        $product = Product::factory()->create();

        DB::transaction(function () use ($product): void {
            $files = new ProductFiles;
            app(SaveProductMedia::class)->handle($product, [$this->uploadRow(UploadedFile::fake()->image('a.png', 900, 500))], null, false, $files);

            $this->assertSame([], Storage::disk('public')->allFiles('products/'.$product->id.'/images/thumbs'));
        });

        $path = $product->images()->first()->path;

        foreach (array_keys(Thumbnail::PRODUCT_VARIANTS) as $width) {
            Storage::disk('public')->assertExists(Thumbnail::path($path, $width));
        }
    }

    public function test_rolled_back_save_writes_no_variants(): void
    {
        $product = Product::factory()->create();
        $files = new ProductFiles;

        try {
            DB::transaction(function () use ($product, $files): void {
                app(SaveProductMedia::class)->handle($product, [$this->uploadRow(UploadedFile::fake()->image('a.png', 900, 500))], null, false, $files);

                throw new RuntimeException('Save failed');
            });
        } catch (RuntimeException) {
            $files->discardStored();
        }

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_gd_failure_does_not_fail_the_save(): void
    {
        $product = Product::factory()->create();
        Log::spy();

        DB::transaction(function () use ($product): void {
            app(SaveProductMedia::class)->handle(
                $product,
                [$this->uploadRow(UploadedFile::fake()->create('broken.png', 10, 'image/png'))],
                null,
                false,
                new ProductFiles,
            );
        });

        $image = $product->images()->first();

        $this->assertNotNull($image);
        Storage::disk('public')->assertExists($image->path);
        $this->assertSame($image->path, $this->relative(Thumbnail::url($image->path, 480)));
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_removing_an_image_removes_its_variants(): void
    {
        $product = Product::factory()->create();
        $path = $this->storePng('products/'.$product->id.'/images/old.png', 500, 300);
        $image = ProductImage::factory()->for($product)->create(['path' => $path]);
        app(ThumbnailGenerator::class)->forProductImage($path);
        $keptPath = $this->storePng('products/'.$product->id.'/images/kept.png', 500, 300);
        $kept = ProductImage::factory()->for($product)->create(['path' => $keptPath]);
        app(ThumbnailGenerator::class)->forProductImage($keptPath);

        $files = new ProductFiles;
        DB::transaction(function () use ($product, $files, $kept): void {
            app(SaveProductMedia::class)->handle($product, [['id' => $kept->id, 'upload' => null, 'alt' => []]], null, false, $files);
        });
        $files->deleteObsolete();

        $this->assertNull($image->fresh());
        Storage::disk('public')->assertMissing($path);

        foreach (array_keys(Thumbnail::PRODUCT_VARIANTS) as $width) {
            Storage::disk('public')->assertMissing(Thumbnail::path($path, $width));
            Storage::disk('public')->assertExists(Thumbnail::path($keptPath, $width));
        }
    }

    public function test_force_delete_removes_thumbnails_with_the_product_folder(): void
    {
        $product = Product::factory()->create();
        $path = $this->storePng('products/'.$product->id.'/images/a.png', 500, 300);
        ProductImage::factory()->for($product)->create(['path' => $path]);
        app(ThumbnailGenerator::class)->forProductImage($path);

        $product->forceDelete();

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /**
     * @return array<string, mixed>
     */
    private function vendorData(): array
    {
        return ['name' => 'Vendor', 'slug' => 'vendor', 'market' => Market::Local->value, 'partner_level' => PartnerLevel::Reseller->value];
    }

    public function test_vendor_logo_gets_a_variant_and_a_replaced_logo_loses_it(): void
    {
        $save = app(SaveVendor::class);

        $vendor = $save->handle(null, $this->vendorData(), UploadedFile::fake()->image('logo.png', 500, 200));
        $first = $vendor->logo;

        Storage::disk('public')->assertExists(Thumbnail::path($first, 360));

        $vendor = $save->handle($vendor, $this->vendorData(), UploadedFile::fake()->image('new.png', 500, 200));

        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertMissing(Thumbnail::path($first, 360));
        Storage::disk('public')->assertExists(Thumbnail::path($vendor->logo, 360));
    }

    public function test_removing_a_logo_or_deleting_the_vendor_removes_the_variant(): void
    {
        $save = app(SaveVendor::class);

        $vendor = $save->handle(null, $this->vendorData(), UploadedFile::fake()->image('logo.png', 500, 200));
        $save->handle($vendor, $this->vendorData(), null, true);

        $this->assertSame([], Storage::disk('public')->allFiles());

        $vendor = $save->handle($vendor, $this->vendorData(), UploadedFile::fake()->image('logo.png', 500, 200));
        app(DeleteCatalogRecord::class)->handle($vendor);

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_broken_logo_keeps_the_vendor_save(): void
    {
        Log::spy();

        $vendor = app(SaveVendor::class)->handle(null, $this->vendorData(), UploadedFile::fake()->create('logo.png', 10, 'image/png'));

        $this->assertTrue($vendor->exists);
        Storage::disk('public')->assertExists($vendor->logo);
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_backfill_command_generates_only_what_is_missing(): void
    {
        $product = Product::factory()->create();
        $path = $this->storePng('products/'.$product->id.'/images/old.png', 500, 300);
        ProductImage::factory()->for($product)->create(['path' => $path]);
        $logo = $this->storePng('vendors/old.png', 500, 300);
        Vendor::factory()->create(['logo' => $logo]);

        $this->artisan('catalog:thumbnails')->expectsOutputToContain('Generated: 2, skipped: 0, failed: 0.')->assertSuccessful();

        Storage::disk('public')->assertExists(Thumbnail::path($path, 1280));
        Storage::disk('public')->assertExists(Thumbnail::path($logo, 360));

        $this->artisan('catalog:thumbnails')->expectsOutputToContain('Generated: 0, skipped: 2, failed: 0.')->assertSuccessful();
        $this->artisan('catalog:thumbnails --force')->expectsOutputToContain('Generated: 2, skipped: 0, failed: 0.')->assertSuccessful();
    }

    public function test_backfill_command_reports_files_it_could_not_process(): void
    {
        ProductImage::factory()->create(['path' => 'products/1/images/gone.png']);

        $this->artisan('catalog:thumbnails')->expectsOutputToContain('failed: 1.')->assertFailed();
    }

    public function test_url_prefers_the_variant_and_falls_back_to_the_original(): void
    {
        $path = $this->storePng('products/1/images/a.png', 500, 300);

        $this->assertSame($path, $this->relative(Thumbnail::url($path, 480)));
        $this->assertNull(Thumbnail::srcset($path));

        app(ThumbnailGenerator::class)->forProductImage($path);

        $this->assertSame(Thumbnail::path($path, 480), $this->relative(Thumbnail::url($path, 480)));
        $this->assertSame(
            Storage::disk('public')->url(Thumbnail::path($path, 480)).' 480w, '.Storage::disk('public')->url(Thumbnail::path($path, 800)).' 800w',
            Thumbnail::srcset($path),
        );

        $this->assertNull(Thumbnail::url(null, 480));
        $this->assertNull(Thumbnail::srcset(null));
    }

    private function relative(?string $url): string
    {
        return ltrim(str_replace(Storage::disk('public')->url(''), '', (string) $url), '/');
    }
}
