<?php

namespace App\Services;

use App\Enums\LeadType;
use App\Enums\SalesModel;
use App\Models\Edition;
use App\Models\Product;
use App\Support\LeadLink;

/**
 * The CTA matrix of the product page (catalog spec §5.3), in one place because two owner answers can change it:
 * the lead action of referral products and the "Try" wording. Red stays on the site; anything that leaves it is ghost.
 *
 * Every link is an array: label, href, external (true: new tab, rel="sponsored nofollow noopener", arrow icon).
 *
 * @phpstan-type CtaLink array{label: string, href: string, external: bool}
 */
final readonly class ProductPageCtas
{
    /**
     * @param  CtaLink  $heroPrimary  red, data-hide-mobile-cta
     * @param  ?CtaLink  $heroSecondary  ghost; null: none
     * @param  ?string  $heroNote  muted line under the hero CTAs
     * @param  array{label: string, href: string, variant: string}  $header  pass as headerCta to x-layouts.app
     * @param  CtaLink  $stickyPrimary  phone sticky bar, red
     * @param  ?CtaLink  $stickySecondary  phone sticky bar, ghost; null: the primary takes the full width
     * @param  string  $finalTitle  h2 of the final band
     * @param  CtaLink  $finalPrimary  red
     * @param  ?CtaLink  $finalSecondary  ghost
     */
    public function __construct(
        public array $heroPrimary,
        public ?array $heroSecondary,
        public ?string $heroNote,
        public array $header,
        public array $stickyPrimary,
        public ?array $stickySecondary,
        public string $finalTitle,
        public array $finalPrimary,
        public ?array $finalSecondary,
    ) {}

    public static function for(Product $product): self
    {
        $tryUrl = $product->referralTarget() === null ? null : route('products.go', ['slug' => $product->slug]);

        if ($product->isComingSoon()) {
            return self::build($product, LeadType::Consultation, __('catalog.cta.ask_product'), __('catalog.cta.ask_product'), null, null, null);
        }

        if ($product->sales_model === SalesModel::Referral) {
            return self::build(
                $product,
                LeadType::Consultation,
                __('ui.cta.consultation'),
                __('ui.cta.consultation_short'),
                $tryUrl === null ? null : self::try(__('catalog.cta.try_register'), $tryUrl),
                $tryUrl === null ? null : self::try(__('catalog.card.try'), $tryUrl),
                $tryUrl === null ? null : __('catalog.product.vendor_site_note'),
            );
        }

        return self::build(
            $product,
            LeadType::Demo,
            __('ui.cta.request_demo'),
            __('ui.cta.request_demo'),
            self::link(__('catalog.cta.request_price'), LeadLink::to(LeadType::Price, 'product_hero_price', $product)),
            self::link(__('catalog.cta.price_short'), LeadLink::to(LeadType::Price, 'product_sticky_price', $product)),
            null,
        );
    }

    /**
     * The action of a plan card: "Ask" on coming_soon, a consultation on referral, otherwise a price request.
     *
     * @return array{label: string, href: string}
     */
    public static function forPlan(Product $product, Edition $edition): array
    {
        [$type, $label] = match (true) {
            $product->isComingSoon() => [LeadType::Consultation, __('catalog.cta.ask_product')],
            $product->sales_model === SalesModel::Referral => [LeadType::Consultation, __('ui.cta.consultation')],
            default => [LeadType::Price, __('catalog.cta.request_plan')],
        };

        return ['label' => $label, 'href' => LeadLink::to($type, 'product_plan', $product, $edition)];
    }

    /**
     * The action of a compare column (spec §7.4): the same rules as the hero, one link. A referral product with no
     * safe link gets the consultation its product page leads with. Always ghost in the view.
     *
     * @return CtaLink
     */
    public static function forCompare(Product $product): array
    {
        if ($product->isComingSoon()) {
            return self::link(__('catalog.cta.ask_product'), LeadLink::to(LeadType::Consultation, 'compare_column', $product));
        }

        if ($product->sales_model !== SalesModel::Referral) {
            return self::link(__('ui.cta.request_demo'), LeadLink::to(LeadType::Demo, 'compare_column', $product));
        }

        return $product->referralTarget() === null
            ? self::link(__('ui.cta.consultation'), LeadLink::to(LeadType::Consultation, 'compare_column', $product))
            : self::try(__('catalog.card.try'), route('products.go', ['slug' => $product->slug]));
    }

    /**
     * @param  ?CtaLink  $heroSecondary
     * @param  ?CtaLink  $stickySecondary
     */
    private static function build(
        Product $product,
        LeadType $type,
        string $label,
        string $stickyLabel,
        ?array $heroSecondary,
        ?array $stickySecondary,
        ?string $heroNote,
    ): self {
        $finalSecondary = $heroSecondary;

        if ($type === LeadType::Demo) {
            $finalSecondary = self::link(__('catalog.cta.request_price'), LeadLink::to(LeadType::Price, 'product_final', $product));
        }

        return new self(
            self::link($label, LeadLink::to($type, 'product_hero', $product)),
            $heroSecondary,
            $heroNote,
            ['label' => $label, 'href' => LeadLink::to($type, 'product_header', $product), 'variant' => 'ghost'],
            self::link($stickyLabel, LeadLink::to($type, 'product_sticky', $product)),
            $stickySecondary,
            $product->isComingSoon() ? __('catalog.product.final_ask') : __('catalog.product.final_title'),
            self::link($label, LeadLink::to($type, 'product_final', $product)),
            $finalSecondary,
        );
    }

    /**
     * @return CtaLink
     */
    private static function link(string $label, string $href): array
    {
        return ['label' => $label, 'href' => $href, 'external' => false];
    }

    /**
     * @return CtaLink
     */
    private static function try(string $label, string $href): array
    {
        return ['label' => $label, 'href' => $href, 'external' => true];
    }
}
