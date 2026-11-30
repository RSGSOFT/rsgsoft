<?php

namespace App\Services;

use App\Enums\PartnerLevel;
use App\Models\Vendor;
use App\Support\LocalizedText;
use App\Support\SafeMarkdown;
use App\Support\SafeUrl;
use App\Support\Thumbnail;
use Locale;

/**
 * The public face of a vendor, shared by the product page, the vendor list and the vendor page, so the partner rules
 * (spec §6.1) live in one place. The referral level has no badge and no sentence: it is not a trust signal.
 */
class VendorCard
{
    /**
     * What every vendor block shows.
     *
     * @return array{name: string, url: string, logoUrl: ?string, badge: ?array{level: PartnerLevel, label: string}, country: ?string, market: ?string}
     */
    public static function summary(Vendor $vendor): array
    {
        $level = self::publicLevel($vendor);

        return [
            'name' => $vendor->name,
            'url' => route('vendors.show', ['slug' => $vendor->slug]),
            'logoUrl' => Thumbnail::url($vendor->logo, 360),
            'badge' => $level === null ? null : ['level' => $level, 'label' => $level->label()],
            'country' => self::country($vendor->country),
            'market' => $vendor->market?->label(),
        ];
    }

    /**
     * Wide variant of x-vendor-card, on the product page.
     *
     * @return array{name: string, url: string, logoUrl: ?string, badge: ?array{level: PartnerLevel, label: string}, country: ?string, market: ?string, description: ?string, websiteUrl: ?string}
     */
    public static function wide(Vendor $vendor): array
    {
        return [
            ...self::summary($vendor),
            'description' => SafeMarkdown::toText(LocalizedText::text($vendor, 'description')),
            'websiteUrl' => self::websiteUrl($vendor),
        ];
    }

    /**
     * Compact variant of x-vendor-card, on the vendor list.
     *
     * @param  int  $productCount  published products of the vendor
     * @return array{name: string, url: string, logoUrl: ?string, badge: ?array{level: PartnerLevel, label: string}, country: ?string, market: ?string, productCount: int, productCountLabel: string}
     */
    public static function compact(Vendor $vendor, int $productCount): array
    {
        return [
            ...self::summary($vendor),
            'productCount' => $productCount,
            'productCountLabel' => self::productCountLabel($productCount),
        ];
    }

    /**
     * The sentence next to the badge on the vendor page.
     */
    public static function sentence(Vendor $vendor): ?string
    {
        $level = self::publicLevel($vendor);

        return $level === null ? null : __('catalog.vendor.level.'.$level->value, ['vendor' => $vendor->name]);
    }

    /**
     * For example "3 solutions".
     */
    public static function productCountLabel(int $count): string
    {
        return trans_choice('catalog.results.count', $count, ['count' => $count]);
    }

    public static function websiteUrl(Vendor $vendor): ?string
    {
        return SafeUrl::http($vendor->website_url);
    }

    /**
     * The level to show publicly, or null when there is nothing to claim.
     */
    private static function publicLevel(Vendor $vendor): ?PartnerLevel
    {
        $level = $vendor->partner_level;

        return $level === PartnerLevel::Referral ? null : $level;
    }

    /**
     * Country name in the current locale; the ISO code when intl is missing or has no name for it.
     */
    private static function country(?string $code): ?string
    {
        if (blank($code)) {
            return null;
        }

        if (! class_exists(Locale::class)) {
            return strtoupper($code);
        }

        $name = Locale::getDisplayRegion('-'.$code, app()->getLocale());

        return $name === false || $name === '' ? strtoupper($code) : $name;
    }
}
