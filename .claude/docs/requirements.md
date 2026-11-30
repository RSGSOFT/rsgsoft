# RSG SOFT — requirements

Status: approved scope v1 (2026-11-03). Items marked **[to confirm]** need the owner's answer before they are built or published.

## 1. Business context
- RSG SOFT sells and implements software from **local and global vendors** (POS, ERP, accounting, warehouse, CRM, e-commerce, HoReCa, pharmacy, BI) and its own products.
- It also does custom development, and services and integrates **Auto-ID equipment** (setup, repair, integrations, driver software). It does not sell equipment (owner 2026-11-30).
- Visitors are business owners and IT managers in Uzbekistan: shops, chains, warehouses, restaurants, pharmacies, manufacturers. Most read Uzbek or Russian; many use phones.
- The site's job: help a visitor **find the right software, compare, and request a demo or price**. Every request reaches the sales team in Telegram within seconds.

## 2. Scope v1
| Area | Managed in admin? |
|---|---|
| Software catalog (vendors, categories, products, plans, features, industries, integrations, compatible hardware, screenshots) | **Yes** |
| Leads (demo/price/consultation/pilot requests) | **Yes** (view, change status, notes) |
| Home, Services, Auto-ID, Startup, Contact page texts | No — Blade + `lang/` files |
| Admin users | Yes (simple, admins only) |

Out of scope for v1: vendor self-service login, online payment, customer accounts, blog. Keep the data model ready for vendor login later (products belong to vendors).

## 3. Languages and URLs
- Locales: `uz`, `ru`, `en`. URL prefix `/{locale}`. `/` redirects to the visitor's preferred supported language, else the default locale **uz**.
- Language switcher keeps the same page.
- `hreflang` alternates and `x-default` on every public page.

## 4. Data model (catalog)
Translatable = JSON column with `uz`, `ru`, `en` keys. Product and vendor **names** are not translated.

### vendors
id, name, slug (unique), logo (path, nullable), country (ISO-3166 alpha-2), market (`local` | `global`), partner_level (`own_product` | `certified_partner` | `reseller` | `referral`), website_url, description (translatable, rich text), is_active, sort_order, timestamps.

### categories
id, parent_id (nullable, one level of nesting), name (translatable), slug (unique), description (translatable), icon (nullable string), sort_order, is_active, timestamps.
Initial list (seed): POS, ERP, Accounting, Warehouse (WMS), CRM, E-commerce, HoReCa, Pharmacy, BI & Analytics, RSG products.

### products
id, vendor_id, category_id (main category), name, slug (unique), tagline (translatable, ≤ 120 chars), description (translatable, rich text),
deployment (JSON array of enum: `cloud`, `on_premise`, `hybrid`),
platforms (JSON array of enum: `windows`, `macos`, `linux`, `android`, `ios`, `web`),
business_sizes (JSON array of enum: `micro`, `small`, `medium`, `enterprise`),
ui_languages (JSON array: `uz`, `ru`, `en`, other ISO codes),
price_display (`on_request` | `from_price` | `hidden`), price_from (decimal, nullable), currency (`UZS` | `USD`), price_period (`month` | `year` | `one_time`, nullable),
status (`draft` | `active` | `coming_soon` | `archived`), is_featured, video_url (nullable), brochure (path, nullable), website_url (nullable),
meta_title, meta_description (translatable, nullable), sort_order, published_at (nullable), timestamps, soft deletes.
Only `active` and `coming_soon` products are public; `coming_soon` shows no request-price button, only "notify me / ask".

### product_images
id, product_id, path, alt (translatable), sort_order.

### editions (plans)
id, product_id, name, slug (unique per product), description (translatable), includes (translatable, list of short lines),
license_type (`subscription` | `perpetual` | `free`), price_display (`on_request` | `from_price` | `exact`), price (decimal, nullable), currency, price_period (`month` | `year` | `one_time`, nullable),
limits (JSON: users, stores, terminals — nullable ints), is_recommended, sort_order, timestamps.

### industries + industry_product
industries: id, name (translatable), slug, icon, sort_order. Seed: Retail, Supermarkets, Warehouse & logistics, Pharmacy, HoReCa, Manufacturing, Distribution, Services.

### integrations + integration_product
integrations: id, name, slug, type (`accounting` | `fiscal` | `payment` | `marketplace` | `delivery` | `bank` | `other`), logo (nullable).
Pivot has `note` (translatable, nullable). Seed only generic names that are certain (e.g. "1C"); everything else **[to confirm]**.

### hardware_types + hardware_type_product
hardware_types: id, name (translatable), slug. Seed: barcode scanner, label printer, receipt printer, scale, PDA terminal, POS terminal, ESL, kiosk, RFID reader.
Pivot has `note` (translatable, nullable), e.g. supported models.

### feature_groups, features, feature_product
feature_groups: id, name (translatable), sort_order.
features: id, feature_group_id, name (translatable), slug, description (translatable, nullable), sort_order.
feature_product: product_id, feature_id, value (`yes` | `partial` | `addon` | `no`), note (translatable, nullable).
Used for the compare page. Missing pivot row = "unknown", shown as "—" (never as "no").

### leads
id, type (`demo` | `price` | `consultation` | `startup_pilot` | `contact`), product_id, edition_id, vendor_id (all nullable),
name, phone, company (nullable), email (nullable), stores_count (`1` | `2-5` | `6-20` | `20+`, nullable), message (nullable),
locale, source_url, utm (JSON, nullable), ip_hash, status (`new` | `in_progress` | `won` | `lost` | `spam`), manager_note (nullable), telegram_sent_at (nullable), timestamps.

## 5. Admin panel (Livewire 4 + Tailwind, no Filament — owner decision 2026-11-03)
- Screens (list + form): Vendors, Categories, Products (tabs: General, Pricing & plans, Features, Industries & integrations, Hardware, Media, SEO), Industries, Integrations, Hardware types, Feature groups/features, Leads, Users.
- Language tabs (uz/ru/en) on translatable fields; show which languages are missing.
- Product list filters: vendor, category, status, featured. Bulk publish/unpublish.
- Leads: list with filters (status, type, product, date), status change, note, "open in Telegram" not needed. Dashboard widget: new leads today/this week.
- Admin URL: `/admin`, login only for users with `is_admin`.

## 6. Public pages
| Route | Content |
|---|---|
| `/{locale}` | Home: hero, what we do (software / development / Auto-ID / service), featured products, categories, industries, how we work (audit → proposal → pilot → installation → support), partners (vendor logos), Startup teaser, contact CTA |
| `/{locale}/solutions` | All products with filters: category, vendor, industry, business size, deployment, platform, local/global, has price. Mobile: filters in a bottom sheet. Sort: featured, name, price |
| `/{locale}/solutions/{category}` | Same, pre-filtered, with category intro text |
| `/{locale}/products/{slug}` | Product: tagline, screenshots, plans with prices or "on request", features by group, industries, integrations, compatible hardware, vendor card, brochure, video link, sticky "Request demo / price" |
| `/{locale}/compare?p=slug1,slug2,slug3` | Up to 3 products side by side by feature groups; "add to compare" on cards, kept in localStorage |
| `/{locale}/vendors`, `/{locale}/vendors/{slug}` | Partner list and vendor page with its products |
| `/{locale}/services` | Custom development, integrations, implementation, support |
| `/{locale}/auto-id` | Equipment types we service and integrate, integrations and drivers, setup and repair service — static text v1. No equipment sales, packages or prices (owner 2026-11-30) |
| `/{locale}/startup` | Startup ecosystem: vision, 4 layers, 12 projects with status labels, roadmap, "Become a pilot partner" |
| `/{locale}/contact` | Contacts and general form |
| `POST /{locale}/leads` | Lead endpoint (all forms) |
| `/sitemap.xml`, `/robots.txt` | SEO |

## 7. Startup section content
Layers and projects (statuses **[to confirm]**; show only statuses the owner confirms):
1. Core — **RSG Hub** (device server, one product/price base, sync), **RSG Connect** (1C, Frontol, fiscal, payment connectors).
2. In-store devices — **RSG POS** (Android + desktop, offline), **RSG Scale** (PLU to scales), **RSG Shelf** (ESL + price checkers), **RSG SelfCheck** (self-checkout with weight control), **RSG Kiosk** (self-service kiosks).
3. Mobile and online — **RSG Mobile** (PDA app for receiving, inventory, labels), **RSG Shop** (online shop on the same catalog).
4. Intelligence and security — **RSG Insight** (Claude-powered sales analyst), **RSG Docs AI** (invoices/import documents to data), **RSG Guard** (audit log, roles, AI loss prevention).
Roadmap: Phase 1 Connect, SelfCheck, Mobile, Insight pilot → Phase 2 Hub MVP, Scale, Shelf → Phase 3 POS, Shop, Guard, Docs AI.
Statuses: `idea` | `in_development` | `pilot` | `live`. Projects using Claude get a "Claude AI" badge.

## 8. Leads and Telegram
- All forms post to one endpoint. Validation: name ≥ 2 chars, phone 9–15 digits, honeypot field `website` must be empty, max 5 leads per IP per hour (Laravel RateLimiter).
- Save the lead first, then notify Telegram through a **queued** job (retry 3 times). If Telegram fails the lead is still saved and visible in admin.
- Message includes type, product/plan/vendor (with admin link), name, phone, company, stores, message, language, page, time (Asia/Tashkent).
- Config: `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_IDS` (comma-separated).

## 9. Design
- Follow `.claude/docs/design/theme.html`: brand red `#E51932`, Chakra Petch (display), IBM Plex Sans (body), IBM Plex Mono (labels/data), light and dark themes, mobile-first breakpoints 700px and 1000px, 48px tap targets.
- Logo: `.claude/docs/design/rsg-logo.jpg` (white RSG on red).
- Details in the `rsg-design-system` skill.

## 10. Non-functional
- Mobile Lighthouse ≥ 90 for performance, accessibility, SEO on home, catalog and product pages.
- No N+1 queries on catalog/product pages (eager load; test with query count where practical).
- Images: resized thumbnails, `loading="lazy"`, width/height set.
- Security: CSRF on forms, rate limiting, admin behind auth, no secrets in the repo.
- Content is cached where safe (catalog filters) and the cache is cleared when admin saves.

## 11. Open questions (owner)
1. Default locale: `uz` or `ru`? **Decided 2026-11-03: `uz`.**
2. Vendor list and partner levels to publish (no names until confirmed).
3. Prices: which products show "from" prices?
4. Startup project statuses.
5. Real contacts: phone, email, Telegram, address.
6. Numbers and case studies allowed on the home page.
