---
name: software-catalog
description: Domain rules for the RSG SOFT software catalog (vendors, categories, products, editions/plans, features and comparison, industries, integrations, compatible hardware, leads). Use when creating or changing catalog models, queries, admin resources, filters, product pages or the compare page.
---

# Software catalog — domain rules

The full schema is in `.claude/docs/requirements.md` §4. This skill explains how the pieces behave.

## Entities in one sentence each
- **Vendor**: the software maker. `partner_level` says how RSG SOFT is connected: `own_product`, `certified_partner`, `reseller`, `referral`. `market`: `local` or `global`.
- **Category**: POS, ERP, Accounting, WMS, CRM, E-commerce, HoReCa, Pharmacy, BI, RSG products. One level of sub-categories at most. Each product has one main category.
- **Product**: one software product of a vendor. Carries filters (deployment, platforms, business sizes, interface languages), price display, status.
- **Edition**: a plan of a product (Start, Business, Enterprise…) with license type, price and limits.
- **Feature**: a capability in a group (e.g. group "Sales", feature "Offline mode"). Product–feature value: `yes`, `partial`, `addon`, `no`. No row = unknown.
- **Industry**, **Integration**, **Hardware type**: many-to-many tags on products with an optional translatable note.
- **Lead**: a request from the site, optionally tied to product, edition and vendor.

## Visibility
- Public products: `status in (active, coming_soon)` **and** vendor `is_active` **and** category `is_active` **and** (`published_at` null or ≤ now). Put this in one scope `Product::published()` and use it everywhere (catalog, vendor page, sitemap, compare, search).
- `draft` and `archived` never appear publicly, including in the sitemap and compare.
- `coming_soon`: visible, labelled, no price, CTA becomes "Ask about this product".

## Price display (one service, e.g. `App\Services\PriceFormatter`)
| price_display | Shows |
|---|---|
| `on_request` | "Price on request" |
| `from_price` | "from 1 200 000 so'm / month" (needs `price_from`; if missing, fall back to "on request" and log a warning) |
| `exact` (editions only) | "1 200 000 so'm / month" |
| `hidden` | nothing, CTA "Request price" |
- UZS format: space as thousands separator, no decimals, "so'm" (uz), "сум" (ru), "UZS" (en). USD: "$1,200".
- Period labels: month / year / one-time license, translated.
- Never compute or guess prices. Never show a price from a draft edition.

## Filters (catalog page)
- Query-string based: `?category=pos&vendor=x&industry=retail&size=small&deployment=cloud&platform=android&market=local&priced=1&sort=featured`.
- JSON array filters with `whereJsonContains`; many-to-many with `whereHas`.
- Counts per filter option are optional in v1; if added, cache them.
- Always eager load what cards show: vendor, category, first image, editions price summary.
- Empty result: show a helpful empty state with "Reset filters" and "Ask us to find software" (lead type `consultation`).

## Compare
- Up to 3 published products. Rows grouped by feature group, in `sort_order`.
- Values: yes ✓, partial, addon (paid add-on), no ✗, unknown "—". Never show unknown as "no".
- Also compare: vendor, deployment, platforms, business sizes, languages, price display, integrations, hardware.

## Slugs and URLs
- Slugs unique, lowercase, ASCII, stable after publishing (don't regenerate on name change; admin can edit deliberately).
- Product URL: `/{locale}/products/{slug}`; category: `/{locale}/solutions/{category-slug}`; vendor: `/{locale}/vendors/{slug}`.

## Caching
- Cache catalog filter options and category menus; clear the related cache in model `saved`/`deleted` events or the service used by the admin.

## Facts
Vendor names, partner levels, prices and feature values must come from the owner. Demo data is allowed only in seeders and must be labelled `[DEMO]`.
