<?php

namespace App\Services;

use App\Enums\FeatureValue;
use App\Enums\IntegrationType;
use App\Enums\PartnerLevel;
use App\Enums\SalesModel;
use App\Models\Feature;
use App\Models\HardwareType;
use App\Models\Industry;
use App\Models\Integration;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\LocalizedText;
use App\Support\SafeMarkdown;
use App\Support\SafeUrl;
use App\Support\Thumbnail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Everything the product page shows (catalog spec §5). The rules live here, not in Blade, and the view never gets the
 * Product model: this object holds only public data, so sales terms can not leak from a template.
 *
 * Load the product with Product::published() and the forPage() scope. It is read live on every request: visibility
 * must be exact for one known product, and models can not be cached (cache.serializable_classes is false).
 * The price fields $comingSoon, $price, $priceText and $leadUrl fit x-price-line's :card.
 */
final readonly class ProductPage
{
    /**
     * Feature values listed on this page. `no` is left to the compare page, and unknown (no row) is never listed.
     * Owner question: add FeatureValue::No here if `no` should show.
     *
     * @var list<FeatureValue>
     */
    public const SHOWN_FEATURE_VALUES = [FeatureValue::Yes, FeatureValue::Partial, FeatureValue::Addon];

    /**
     * Jump nav renders from this many anchors.
     */
    public const JUMP_NAV_MIN_ANCHORS = 3;

    /**
     * @param  list<array{url: ?string, label: string}>  $breadcrumbs  for x-breadcrumbs; the last one is the product
     * @param  list<string>  $deployment  labels
     * @param  list<string>  $platforms  labels
     * @param  list<string>  $businessSizes  labels
     * @param  list<string>  $languages  uppercase ISO codes
     * @param  list<array{full: string, src: string, srcset: ?string, thumb: string, alt: string}>  $gallery
     * @param  list<ProductPlan>  $plans
     * @param  list<array{name: string, open: bool, count: int, features: list<array{name: string, description: ?string, value: FeatureValue, note: ?string}>}>  $featureGroups
     * @param  list<array{name: string, url: string}>  $industries
     * @param  list<array{type: IntegrationType, label: string, items: list<array{name: string, logoUrl: ?string, note: ?string}>}>  $integrationGroups
     * @param  list<array{name: string, note: ?string}>  $hardware
     * @param  ?array{url: string, type: string, size: string}  $brochure  null also when the file is missing on the disk
     * @param  array{name: string, url: string, logoUrl: ?string, badge: ?array{level: PartnerLevel, label: string}, country: ?string, market: ?string, description: ?string, websiteUrl: ?string}  $vendor
     * @param  list<array{key: string, anchor: string, title: string, band: 'bg'|'surface'}>  $sections  rendered sections, in order
     * @param  list<array{anchor: string, title: string}>  $jumpNav  empty: do not render
     * @param  array{title: string, description: ?string, canonical: string, image: ?string}  $seo
     */
    public function __construct(
        public string $name,
        public string $slug,
        public array $breadcrumbs,
        public ?string $categoryName,
        public ?string $categoryUrl,
        public bool $comingSoon,
        public PriceTag $price,
        public ?string $priceText,
        public ?string $tagline,
        public ?string $taglineLocale,
        public ?HtmlString $description,
        public ?string $descriptionLocale,
        public array $deployment,
        public array $platforms,
        public array $businessSizes,
        public array $languages,
        public array $gallery,
        public array $plans,
        public array $featureGroups,
        public array $industries,
        public array $integrationGroups,
        public array $hardware,
        public string $hardwareUrl,
        public ?array $brochure,
        public ?string $videoUrl,
        public array $vendor,
        public ProductPageCtas $ctas,
        public array $sections,
        public array $jumpNav,
        public array $seo,
        public ?string $leadUrl = null,
    ) {}

    public static function for(Product $product): self
    {
        $comingSoon = $product->isComingSoon();
        $price = app(PriceFormatter::class)->forProduct($product);
        [$tagline, $taglineLocale] = LocalizedText::first($product, 'tagline');
        [$descriptionText, $descriptionLocale] = LocalizedText::first($product, 'description');
        $description = SafeMarkdown::toHtml($descriptionText);
        $category = $product->category;
        $categoryUrl = route('solutions.category', ['category' => $category->slug]);

        $plans = self::plans($product);
        $featureGroups = self::featureGroups($product);
        $industries = self::industries($product);
        $integrationGroups = self::integrationGroups($product);
        $hardware = self::hardware($product);
        $brochure = self::brochure($product);
        $videoUrl = SafeUrl::http($product->video_url);

        $sections = self::sections([
            'overview' => $description !== null,
            'plans' => $plans !== [],
            'features' => $featureGroups !== [],
            'fit' => $industries !== [] || $integrationGroups !== [] || $hardware !== [],
            'implementation' => self::showsImplementation($product),
            'materials' => $brochure !== null || $videoUrl !== null,
            'vendor' => true,
        ]);

        return new self(
            $product->name,
            $product->slug,
            [
                ['url' => route('home'), 'label' => __('ui.nav.home')],
                ['url' => route('solutions.index'), 'label' => __('catalog.list.title')],
                ['url' => $categoryUrl, 'label' => $category->name],
                ['url' => null, 'label' => $product->name],
            ],
            $category->name,
            $categoryUrl,
            $comingSoon,
            $price,
            $price->text(),
            $tagline,
            $taglineLocale,
            $description,
            $descriptionLocale,
            $product->deployment?->map->label()->values()->all() ?? [],
            $product->platforms?->map->label()->values()->all() ?? [],
            $product->business_sizes?->map->label()->values()->all() ?? [],
            array_map(strtoupper(...), array_values(array_filter((array) $product->ui_languages, 'is_string'))),
            self::gallery($product),
            $plans,
            $featureGroups,
            $industries,
            $integrationGroups,
            $hardware,
            route('auto-id'),
            $brochure,
            $videoUrl,
            VendorCard::wide($product->vendor),
            ProductPageCtas::for($product),
            $sections,
            count($sections) >= self::JUMP_NAV_MIN_ANCHORS
                ? array_map(fn (array $section): array => ['anchor' => $section['anchor'], 'title' => $section['title']], $sections)
                : [],
            self::seo($product, $tagline, $descriptionText),
        );
    }

    /**
     * Owner question: does RSG implement referral products? Until it is known, the block stays off for them.
     */
    private static function showsImplementation(Product $product): bool
    {
        return ! $product->isComingSoon() && $product->sales_model !== SalesModel::Referral;
    }

    /**
     * Hidden sections leave no gap, so bands alternate over the rendered ones. The first follows a surface hero.
     *
     * @param  array<string, bool>  $rendered
     * @return list<array{key: string, anchor: string, title: string, band: 'bg'|'surface'}>
     */
    private static function sections(array $rendered): array
    {
        $titles = [
            'overview' => __('catalog.product.overview'),
            'plans' => __('catalog.product.plans'),
            'features' => __('catalog.product.features'),
            'fit' => __('catalog.product.fit'),
            'implementation' => __('catalog.product.implementation'),
            'materials' => __('catalog.product.materials'),
            'vendor' => __('catalog.product.about_vendor'),
        ];

        $sections = [];

        foreach (array_keys(array_filter($rendered)) as $index => $key) {
            $sections[] = ['key' => $key, 'anchor' => $key, 'title' => $titles[$key], 'band' => $index % 2 === 0 ? 'bg' : 'surface'];
        }

        return $sections;
    }

    /**
     * @return list<array{full: string, src: string, srcset: ?string, thumb: string, alt: string}>
     */
    private static function gallery(Product $product): array
    {
        return $product->images
            ->values()
            ->map(function (ProductImage $image, int $index) use ($product): array {
                $alt = $image->getTranslation('alt', app()->getLocale(), false);

                return [
                    'full' => Thumbnail::url($image->path, 1280),
                    'src' => Thumbnail::url($image->path, 800),
                    'srcset' => Thumbnail::srcset($image->path, [480, 800, 1280]),
                    'thumb' => Thumbnail::url($image->path, 200),
                    'alt' => is_string($alt) && trim($alt) !== '' ? $alt : $product->name.', '.($index + 1),
                ];
            })
            ->all();
    }

    /**
     * The first recommended edition is the recommended plan, so the view never gets two primary buttons.
     *
     * @return list<ProductPlan>
     */
    private static function plans(Product $product): array
    {
        $recommendedId = $product->editions->firstWhere('is_recommended', true)?->getKey();

        return $product->editions
            ->map(fn ($edition): ProductPlan => ProductPlan::for($edition, $product, $edition->getKey() === $recommendedId))
            ->values()
            ->all();
    }

    /**
     * Groups by their sort order, features inside by theirs; groups with nothing to show are left out.
     *
     * @return list<array{name: string, open: bool, count: int, features: list<array{name: string, description: ?string, value: FeatureValue, note: ?string}>}>
     */
    private static function featureGroups(Product $product): array
    {
        $comparison = app(FeatureComparison::class);

        return $product->features
            ->sortBy([
                fn (Feature $a, Feature $b): int => [$a->group->sort_order, $a->group->getKey()] <=> [$b->group->sort_order, $b->group->getKey()],
                fn (Feature $a, Feature $b): int => [$a->sort_order, $a->getKey()] <=> [$b->sort_order, $b->getKey()],
            ])
            ->map(fn (Feature $feature): array => [$feature, $comparison->cell($product, $feature)])
            ->filter(fn (array $row): bool => in_array($row[1]->value, self::SHOWN_FEATURE_VALUES, true))
            ->groupBy(fn (array $row): int => $row[0]->feature_group_id)
            ->values()
            ->map(fn ($rows, int $index): array => [
                'name' => $rows->first()[0]->group->name,
                'open' => $index === 0,
                'count' => $rows->count(),
                'features' => $rows->map(fn (array $row): array => [
                    'name' => $row[0]->name,
                    'description' => LocalizedText::text($row[0], 'description'),
                    'value' => $row[1]->value,
                    'note' => $row[1]->note(),
                ])->values()->all(),
            ])
            ->all();
    }

    /**
     * @return list<array{name: string, url: string}>
     */
    private static function industries(Product $product): array
    {
        return $product->industries
            ->map(fn (Industry $industry): array => [
                'name' => $industry->name,
                'url' => route('solutions.index', ['industry' => $industry->slug]),
            ])
            ->values()
            ->all();
    }

    /**
     * Grouped by type, in enum order.
     *
     * @return list<array{type: IntegrationType, label: string, items: list<array{name: string, logoUrl: ?string, note: ?string}>}>
     */
    private static function integrationGroups(Product $product): array
    {
        $groups = [];

        foreach (IntegrationType::cases() as $type) {
            $items = $product->integrations
                ->filter(fn (Integration $integration): bool => $integration->type === $type)
                ->map(fn (Integration $integration): array => [
                    'name' => $integration->name,
                    'logoUrl' => Thumbnail::url($integration->logo, 360),
                    'note' => LocalizedText::text($integration->pivot, 'note'),
                ])
                ->values()
                ->all();

            if ($items !== []) {
                $groups[] = ['type' => $type, 'label' => $type->label(), 'items' => $items];
            }
        }

        return $groups;
    }

    /**
     * @return list<array{name: string, note: ?string}>
     */
    private static function hardware(Product $product): array
    {
        return $product->hardwareTypes
            ->map(fn (HardwareType $hardware): array => [
                'name' => $hardware->name,
                'note' => LocalizedText::text($hardware->pivot, 'note'),
            ])
            ->values()
            ->all();
    }

    /**
     * Type and size come from the real file. A file missing on the disk gives no brochure, not a dead link.
     *
     * @return ?array{url: string, type: string, size: string}
     */
    private static function brochure(Product $product): ?array
    {
        $path = $product->brochure;
        $disk = Storage::disk(Thumbnail::DISK);

        if (blank($path) || ! $disk->exists($path)) {
            return null;
        }

        return [
            'url' => $disk->url($path),
            'type' => strtoupper(pathinfo($path, PATHINFO_EXTENSION)),
            'size' => self::fileSize($disk->size($path)),
        ];
    }

    /**
     * @param  int  $bytes  e.g. 2516582 => "2.4 MB"
     */
    private static function fileSize(int $bytes): string
    {
        return $bytes >= 1048576
            ? number_format($bytes / 1048576, 1, '.', '').' MB'
            : max(1, (int) round($bytes / 1024)).' KB';
    }

    /**
     * Meta fields first; they are optional, so the title falls back to the name and the description to the tagline,
     * then to the start of the description. Layout x-layouts.app adds the " | RSG SOFT" suffix to the title.
     *
     * The image is the first of the gallery, in the 1280 width that suits a link preview.
     *
     * @return array{title: string, description: ?string, canonical: string, image: ?string}
     */
    private static function seo(Product $product, ?string $tagline, ?string $descriptionText): array
    {
        $excerpt = SafeMarkdown::toText($descriptionText);

        return [
            'title' => LocalizedText::text($product, 'meta_title') ?? $product->name,
            'description' => LocalizedText::text($product, 'meta_description')
                ?? $tagline
                ?? ($excerpt === null ? null : Str::limit($excerpt, 160)),
            'canonical' => route('products.show', ['slug' => $product->slug]),
            'image' => Thumbnail::url($product->images->first()?->path, 1280),
        ];
    }
}
