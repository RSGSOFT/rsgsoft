# Roadmap

Maintained by the main session (PM). Tick items when a stage is done and reviewed by `qa-reviewer`. One stage at a time, with the owner's approval before each.

## Stage 0 — Setup
- [x] Laravel Boost installed (guidelines + skills)
- [ ] MySQL database in OSPanel, `.env` updated by owner (`.env.example` done — waiting for owner)
- [x] Locales `uz`, `ru`, `en` (default `uz`): config, middleware for `/{locale}` prefix, `lang/` folders
- [x] Packages checked for Laravel 13 support and installed: Livewire 4.4, spatie/laravel-translatable 6.15 (no Filament — owner decision 2026-11-03)
- [x] Admin user model flag `is_admin`, seeder for first admin (reads `ADMIN_*` from `.env`)
- [x] Timezone `Asia/Tashkent`
- [x] Telegram config keys in `config/services.php` and `.env.example`

## Stage 1 — Design system and layout
- [x] Tailwind 4 theme tokens from `.claude/docs/design/theme.html` (light + dark)
- [x] Fonts (self-hosted @fontsource), logo, favicon
- [x] Layout: header with menu ("Solutions" dropdown → Software, Services, Auto-ID; then Startup, Contact — owner 2026-11-03), language switcher, mobile menu, footer, sticky mobile CTA
- [x] Blade components: button, card, tag/status pill, section header, form fields, flash/status message
- Notes: 5 stub routes (`solutions.index` — renamed from `catalog.index` 2026-11-03, `services`, `auto-id`, `startup`, `contact`) and `home` render `pages/stub` until their stages. Local-only preview at `/{locale}/ui`. Locale links come from `App\Support\LocaleUrls` (query strings dropped; Stage 4 should whitelist catalog filters). Product card and lead form components are not built yet (Stages 4–5).

## Stage 2 — Catalog data model
- [x] Enums, migrations, models, relations, casts (see requirements §4)
- [x] Factories for every model
- [x] Seeders: categories, industries, hardware types, feature groups (real generic data); demo vendors/products clearly marked `[DEMO]`
- [x] Unit/feature tests for relations, scopes (`published()`), price display logic
- Notes: QA passed with notes (126 tests). Price text via `App\Services\PriceFormatter` (`coming_soon` → hidden; missing price → on request). Compare cells via `App\Services\FeatureComparison` (no row = unknown "—"). Demo data is opt-in: `php artisan db:seed --class=DemoCatalogSeeder` (never in production). Feature groups seeded as a generic editable set; no individual features. Category nesting is guarded only in the model. Lead `status`, `manager_note`, `telegram_sent_at` are not mass-assignable.
- For Stage 3 forms: price > 0 and `price_period` required when priced; tagline ≤ 120; one nesting level, top-level parents only; vendor `country`/`market` required.
- For Stage 5 lead action: derive `vendor_id` from product and `product_id` from edition (never from input); compute `ip_hash` server-side (sha256 with app key).

## Stage 3 — Admin panel (Livewire 4 + Tailwind)
- [x] `/admin` layout, login, admin-only access (`is_admin` middleware)
  - Notes (part 1, QA passed with notes, 151 tests): routes `admin.login`, `admin.logout`, `admin.dashboard`; no locale prefix, admin language from Accept-Language (fallback `uz`); login logic in `App\Actions\Admin\AttemptAdminLogin` (5 tries/min per email+IP); `admin` + `admin.locale` middleware are Livewire-persistent.
  - QA should-fix items done (159 tests): per-IP cap 20/min plus email+IP 5/min, sha1-hashed limiter keys; `TRUSTED_PROXIES` (config `app.trusted_proxies`, applied in `AppServiceProvider::boot()` because config isn't loaded yet in `bootstrap/app.php`); tests for Livewire update after demotion/logout, logout CSRF 419, per-IP lockout; closed mobile sidebar is `inert` (logout button already 48px). Set `TRUSTED_PROXIES` on hosting (Stage 8).
- [x] Livewire list + form screens for all catalog entities with uz/ru/en tabs (products → part 3)
  - Part 2 done (QA passed with notes, 264 tests): vendors (logo PNG/JPG/WebP ≤2 MB, no SVG), categories (one nesting level), industries, integrations, hardware types, feature groups with features inside the group screen. Admin URLs use ids; slugs suggested on create only. Delete blocked when in use (counts soft-deleted products). Run `php artisan storage:link` once for logos.
  - QA follow-ups done (265 tests): SVG logo rejection test; delete guard + delete run in one transaction with a row lock; header no-JS dropdown fallback fixed (`!important` over Tailwind's `[hidden]`); `aria-current="true"` on the Solutions triggers when a child page is active.
- [x] Product form tabs, media upload, features matrix, plans repeater
  - Part 3 done (QA passed with notes, 306 tests): `/admin/products` list (search, filters, soft delete + restore, lead-count warning) and tabbed form (Main, Pricing & plans with editions repeater and live `PriceFormatter` preview, Features, Relations, Media, SEO). Product name is a plain string (not translated, per requirements). Files on `public` disk under `products/{id}/`; force delete removes them. Whole save in one transaction.
  - QA should-fix: tests for foreign image ids / unknown feature id / tampered `productId`; clean empty `products/{id}` dir on failed create; `ProductEdit::render` re-runs ~10 option queries per Livewire update → `#[Computed]` + memoize `product()`; ignore client `key` values.
- [x] Sales model per product (owner decision 2026-11-03) — built 2026-11-04, QA passed with notes (326 tests; migration `2026_11_03_200011_add_sales_model_to_products_table`, default `license_resale`; Sales tab + list badge/filter). QA should-fix: admin `text-red` text (Sales tab "internal" labels, admin nav/logo) → `text-red-text` for AA. Stage 4: add a test that public product pages never contain notes/share. Spec:
  - Migration: `products.sales_model` enum `SalesModel` (`referral` | `license_resale` | `revenue_share`), `referral_url` (required when referral, http/https), admin-only `revenue_share_percent` (decimal, nullable) and `commercial_notes` (text) — hidden from public views/serialization.
  - Admin product form: "Sales" tab with these fields.
  - Public (Stage 4): referral products show a "Try / Register" button via `/{locale}/go/{product-slug}` (counts clicks, redirects to `referral_url`, `rel="sponsored nofollow"`) **and** the RSG lead form.
- [x] Leads screen + dashboard widget
- [x] Cache clear on save
  - Part 4 done 2026-11-04 (QA passed with notes, 365 tests). These are built:
    - `/admin/leads`: search, filters (status, type, product incl. deleted, vendor, date range), and pagination.
    - Lead screen: customer data is read-only; only `status` and `manager_note` can be edited, via `UpdateLead`.
    - Dashboard widget, using `LeadStats`: today, last 7 days, counts per status, and the latest 5 leads.
    - `App\Services\CatalogCache`: a version token, invalidated after every catalog save, delete and restore.
  - Stage 4 must read catalog data only through `CatalogCache::remember()`/`key()`. Exception: the product page (see part 2 note). Seeders and imports must call `invalidate()`.
  - Stage 5: store the phone normalized (digits), so admin search finds it. The Telegram admin link is `route('admin.leads.edit', $lead)`.
  - Admin text contrast: `text-red` → `text-red-text` and `text-ok` → `text-ok-text` everywhere in the admin.
  - QA should-fix, deferred:
    - Dashboard uses `AuthorizesAdmin` instead of a mount-only check.
    - Cache `lead()` in `LeadEdit`.
    - Product and vendor filter options load every row (use a searchable select later).

## Stage 4 — Public catalog
- Plan approved 2026-11-04: design spec (`design/specs/catalog.md`), then part 1 solutions list, part 2 product page + `/go/{slug}`, part 3 vendors, part 4 compare. Owner approves each part after the previous one.
- Owner decisions 2026-11-04:
  - Until the Stage 5 form exists, "Request demo / price" links to `/{locale}/contact` with the product in the query string.
  - Referral clicks: a simple total per product, shown in admin (one migration).
  - Thumbnails: smaller copies made with PHP GD at upload, no new package.
  - Build and test with the `[DEMO]` seeder; real MoySklad data after the owner answers `content/moysklad/texts-draft.md`.
- Include: `coming_soon` hides prices; public pages use `/go/{slug}` only, never `referral_url`; test that share % and notes never reach public pages; all catalog reads through `CatalogCache`.
- [x] Solutions listing (`/{locale}/solutions`, owner renamed "Catalog" → "Solutions" 2026-11-03) with filters (query string), pagination, mobile filter sheet
- [x] Category pages
  - Part 1 done 2026-11-04 (QA passed with notes, 521 tests). Built: shared `x-product-card`, list and category pages, filters, sort, pagination, mobile filter sheet (native `<dialog>`), no-JS path, `lang/*/catalog.php`, GD thumbnails with `php artisan catalog:thumbnails` backfill, `LeadLink`. QA must-fix (huge `?page=` 500) fixed, plus a results heading for screen readers and a 40 MP thumbnail cap.
  - Compare toggle and tray move to part 4 with the compare store. Stub routes (`products.show`, `products.go`, vendors, compare) answer 200 for any slug until parts 2-4: **do not deploy before part 2 and Stage 5**.
  - Deferred from QA: hreflang is not page-aware on `?page=2` (Stage 7); cached ID lists can show a scheduled product up to 10 minutes late, and `total()` may exceed shown cards in that window.
  - Not verified: real MySQL (SQL read only; Cyrillic name sort), real browser at 360/700/1000/1160 px, dark theme, Lighthouse, WebP in hosting GD. Thumbnails ignore EXIF rotation.
  - Part 2 notes from spec: `Str::markdown()` with `.rich` for descriptions, `ui.cta.consultation_short`, referral click total migration.
- [x] Product page
  - Part 2 done 2026-11-04 (QA passed with notes). Built: product page, `/{locale}/go/{slug}` (eligible referral counts the click and redirects; other published products 302 to the product page; unpublished 404), `referral_clicks` total shown in the admin Sales tab (migration `200012`), `SafeMarkdown`, gallery with lightbox. `Locale::default()` now reads `app.fallback_locale`, which fixes `x-default`. QA fixes: Markdown headings demoted, Markdown images removed, lightbox closes if the image fails.
  - The product page is exempt from "catalog reads only through `CatalogCache`": visibility must be exact, models can't be cached, and cached URLs would store the request host. Query count is fixed (tested, at most 12). Later optimisation, if needed: cache primitive data only and build URLs at render time.
  - Stage 7: add `Disallow: /*/go/` to `robots.txt`. Bots and HEAD requests inflate the click total (accepted for v1). No Open Graph or JSON-LD yet (spec puts them in Stage 7).
  - Not verified: real browser, MySQL migration, Lighthouse, contrast of the `.panel-dark` focus ring (about 3.9:1, estimated by hand).
- [x] Vendor list and vendor pages (2026-11-05): `/vendors` and `/vendors/{slug}`, shared partner rules in `App\Services\VendorCard`, 669 tests.
  - The compare toggle arrives with the compare part. The footer "Partners" link is Stage 6, so until then the list is reached only through breadcrumbs; sitemap is Stage 7.
  - Demo vendors have no logo, country or website, and none has 0 or 12+ products, so these cases are covered by tests only.
  - Markdown description headings now fit the page: the highest heading becomes h3 under a section and h2 in the vendor hero.
  - Not verified: real browser (logo failure, 360 px, dark theme, tap targets), MySQL, `intl` country names on hosting.
- [x] Compare page (max 3) (2026-11-05): `/compare?p=a,b,c`, card toggle, tray and `rsg.compare.v1` store in `catalog.js`. QA passed with notes. Last-column × goes to `?p=` so it always lands on the empty state.
  - Browser check on a throwaway SQLite copy: tick, 4th-tick limit, tray and bare `/compare` redirect worked. Not exercised: removing items, pruning, corrupted or blocked storage, tab sync, no-JS, 360 px, dark theme, sticky header offset, MySQL. The two JS fixes made afterwards are not browser-tested. No automated test runs the JS.
  - Known: a ticked product that is later unpublished keeps its place until the visitor opens the compare page.
  - Spec drift to tidy: `data-compare-missing` sits on the status message, not the table; `compare_column` is also used with `type=price`.
- [x] Feature tests for each route and filter (765 tests)

## Stage 5 — Leads
- [x] Lead form component (types: demo, price, consultation, startup_pilot, contact)
- [x] Endpoint, validation, honeypot, rate limit
- [x] Queued Telegram job with retries; tests with `Http::fake()`
- [x] Success/error messages in 3 languages
- Notes: done 2026-11-05 (QA passed with notes, no must-fix, 912 tests). The form is on `/contact`; every CTA keeps linking there with its context. `source` is stored as `cta_source` in the `utm` JSON (no migration). `interest` maps to a lead type and is prefixed to the message. Only saved leads count towards the limit of 5 per hour. No fetch: a normal POST plus small JS. The home page form section belongs to Stage 6. Not yet checked: a real Telegram send, a real queue worker, MySQL, a browser run.

## Stage 6 — Static pages
- [x] Home — hero (dark tech panel, animated system diagram) + 3 solution cards built early on owner request 2026-11-03 (308 tests). Designer review: `.claude/docs/design/specs/home.md` (13-section spec), `direction.md` (site-wide design direction), mockup `mockups/home.html`. Must-fixes applied 2026-11-04 (QA passed, 326 tests): red tokens `red-fill`/`red-fill-hover`/`red-text`/`ok-text` (all pairs ≥ 4.5:1), Russian headings in IBM Plex Sans 600, pulse stops after ~5 s, translated diagram labels, header CTA at md+, one CTA on phones. Owner: main CTA "Get a consultation" with `?source=home_hero|header|sticky` (Stage 5 lead form must store it); designer's new H1/lead/chips. Remaining from review: 4th card "Implementation and support", footer restructure, font subsetting (S6, also fixes gaps around uz ʻ glyph), unify uz apostrophes in `ui.php`; header at 360px fits but logo wraps to 2 lines.
- [x] Services
- [x] Auto-ID
- [x] Startup (12 projects, layers, roadmap, pilot CTA)
- [x] Contact
- Notes: done 2026-11-05 (QA passed with notes, 941 tests). Home finished in `HomePage` service; `x-page-hero`, `x-contacts`; startup data in `config/startup.php` with enum `StartupProjectStatus` and all statuses `null`, so no pills until the owner confirms them. Placeholder cards on the three pages show only under `@env('local')`. Partner strip, trust and FAQ are left out, as is the guide card. Contact page came with Stage 5. Not checked in a browser or on MySQL.

## Stage 7 — SEO and translations
- [x] Meta title/description, Open Graph, canonical, hreflang
- [x] `sitemap.xml`, `robots.txt`
- [x] Translation completeness check (no missing keys in uz/ru/en)
- [x] Placeholder audit: list every `[PLACEHOLDER]` / `[DEMO]` left
- Notes: done 2026-11-05 (QA passed with notes, 979 tests). `/sitemap.xml` via `SitemapBuilder` (cached as route names and slugs, same TTL as the catalog); static `public/robots.txt` with the production host; default canonical, hreflang with `x-default`, Open Graph and Twitter tags in the layout. `TranslationCompletenessTest` checks keys, empties, `:placeholders` and static keys in code; `SeoTextLengthTest` checks length. `lang/{uz,ru}/validation.php` cover only the rules the admin uses. No JSON-LD. Not checked on a real web server, on MySQL or in a browser.

## Stage 8 — QA and deploy
- [x] Full test run, Pint, Lighthouse on mobile (2026-11-05): 980 tests, Pint clean, build fine.
  - Lighthouse 12 mobile, 6 pages (uz, ru, en) on demo data, `php -S` in production mode with no gzip: performance 92–95, accessibility, best practices and SEO 100, CLS 0, LCP 2.6–2.9 s. Server gzip should lower LCP (not measured).
  - Fixed: font loading shifted home, solutions and startup by CLS 0.13–0.14, so the layout now preloads 4 fonts by locale (test in `SeoTest`).
  - `php artisan optimize` works in production mode: 11 URLs and a real lead POST passed on cached config, routes and views.
  - Browser check on a SQLite copy of the local database (owner chose SQLite over MySQL, 2026-11-05), production mode, demo data. All 12 pending migrations ran on the copy. At 360 px: no sideways scroll on 8 pages, dark theme on those, light theme on 2. Mobile menu and filter sheet open, and the sheet closes. Compare: 3-item limit, reload, remove, clear, corrupted storage. Lead form: consent hint, phone error keeps the data, triple click saved 1 lead, success state. No console errors. No bugs found.
  - Not verified: MySQL, real web server, HTTPS, gzip, Telegram, a real phone. Not exercised in the browser: tab sync, blocked storage, no-JS, a filter actually applied, admin screens.
- [x] Deploy guide for hosting on `soft.rsg.uz` (queue worker or cron fallback, storage link, caches): `.claude/docs/deploy.md`
- [x] Go-live checklist: second part of `.claude/docs/deploy.md`

## Open questions
See `.claude/docs/requirements.md` §11. Add new ones here with date.
- 2026-11-03 — Default locale decided: `uz` (requirements §11 Q1 closed).
- 2026-11-03 — Admin panel: Livewire 4 + Tailwind, no Filament (owner decision).
- 2026-11-03 — Project docs moved from `docs/` to `.claude/docs/` (owner request).
- 2026-11-03 — Chakra Petch has no Cyrillic: Russian headings use Segoe UI/system-ui. Keep, or pick a Cyrillic heading font? (one line: `--font-display` in `resources/css/app.css`)
- 2026-11-03 — White text on dark-mode red (#F0364D) is ~3.9:1: fine for bold buttons, low for the small `pilot` status pill. Adjust dark red or the pill style?
- 2026-11-03 — Phone language pills are 40px (not 48px) so the header fits at 360px.
- 2026-11-03 — Footer contacts are `[PLACEHOLDER]` until the owner sends real phone, email, Telegram, address (requirements §11 Q5).
- 2026-11-03 — Mobile menu needs JS; without JS only the footer links remain.
- 2026-11-03 — Decided (owner "fix them now"): free-licence editions show "Free"; price ≤ 0 falls back to on request; an inactive parent category hides its sub-categories' products.
- 2026-11-03 — `coming_soon` products always hide the price (from the software-catalog skill). Confirm.
- 2026-11-03 — Re-running the reference seeders resets names edited in admin (`updateOrCreate`). Switch to `firstOrCreate`?
- 2026-11-03 — Add a `slug` to `feature_groups` (the seeder matches on the English name)?
- 2026-11-03 — Owner: the first resold software is **MoySklad**. Add as the first real vendor/product (via admin after Stage 3, or a real-data seeder)? Needed from owner: partner level, which products/editions, prices or "on request", deployment type, short description in uz/ru/en, logo. Owner sent materials 2026-11-03 → `.claude/docs/content/moysklad/` (ru description + 12 images; several images say "54-ФЗ"/"ОФД"/rubles, i.e. Russia-specific; screenshots look 2016–2017). Still needed: partner level, tariffs and prices for Uzbekistan, logo file, uz/en texts approval, permission to use MoySklad images. Owner decisions 2026-11-03: add MoySklad through a real-data seeder after part 3 (texts reviewed by owner first); use only neutral images 5–12 (skip 1–4: 54-ФЗ/ОФД/АТОЛ banners). MoySklad is also the **reference sample for all solution cards/product pages** (Stage 4 design and future content follow it); texts draft with per-field guidelines + blank template: `.claude/docs/content/moysklad/texts-draft.md`.
- 2026-11-03 — Admin: language switcher (session/user setting) instead of browser language? `lang/{uz,ru}/admin.php` need native-speaker check.
- 2026-11-03 — Admin mobile sidebar is Tab-reachable for a moment before Alpine loads; add CSS `max-lg:invisible` when closed? Per-IP lockout window is 60 s — longer?
- 2026-11-03 — Project folder is not a git repo (`pint --dirty` fails). Run `git init`?
- 2026-11-03 — Admin part 2: add logo upload for integrations? Rich-text editor for descriptions (which one, part 3)? Icon set for categories/industries? Block vendor delete when it has leads (now leads keep data, `vendor_id` → null)? Check case-insensitive Cyrillic search on real MySQL.
- 2026-11-03 — Products admin: bulk publish/unpublish (requirements §5) — does "publish" mean status `active` or `published_at`? Force delete / empty trash needed? Confirm limits (20 editions, 20 images, meta_description ≤ 500). Should many leads ever block product delete? Stage 4 must hide edition prices for `coming_soon` (`PriceFormatter::forEdition` doesn't check status).
- 2026-11-04 — Sales model: hide `referral_url` from serialization too (public only ever sees `/go/{slug}`)? Make revenue share % required for `revenue_share`? Switching model away clears the share permanently — OK? uz labels need native check. New migrations must be renamed to sort after the `2026_11_03_2000xx` catalog stamps.
- 2026-11-04 — Leads admin. Dashboard "this week" is a rolling 7 days; should it be the calendar week? Exclude spam from the counts? Is lead delete, spam purge or a retention rule needed? Store status history (needs a migration)? Is a 5000-character note limit OK? uz/ru lead strings need a native-speaker check.
- 2026-11-04 — Catalog spec (`design/specs/catalog.md`). MoySklad ruble and Russian-interface screenshots OK on an Uzbek site? On referral products: red "Get a consultation", ghost "Try / Register"; does RSG implement referral products? Referral vendors show no badge; is a commission disclosure needed? Partner certificates for vendor pages? Any product really priced in USD? Hide `no` features on the product page? Industry landing pages, site search, service prices, lead magnet and online chat are checklist gaps outside Stage 4: which stage? Implementation prices on product pages?
- 2026-11-04 — Solutions list. "Has price" checkbox shows only when priced and unpriced products both exist: OK? uz and ru texts in `lang/*/catalog.php` need a native-speaker check.
- 2026-11-05 — Vendor pages. Is the "Partners" eyebrow and "Whose software we sell and implement" OK when the list shows a referral vendor? Neutral option: "Vendors whose software is in our catalog". Is a delay of up to 10 minutes OK for a scheduled product going live, or should a scheduler clear the cache? Logo `alt` on the vendor list repeats the name for screen readers (spec §6.2): keep or use `alt=""`? uz and ru `vendor.*` texts need a native-speaker check.
- 2026-11-05 — Compare. Is `compare_column` OK as the source of the "Request a price" link? Wording of `compare.platforms`, `compare.languages` and `compare.link` is not from the spec: confirm in uz/ru/en.
- 2026-11-05 — Leads, for the owner. Is the mapping OK (Software → consultation; Development, Auto-ID, Support → contact)? Should the Telegram message be in English or Uzbek, and should it include the email? Response time for the success message, and the privacy policy page and link (the consent text needs them)? Rename the honeypot `website`, since autofill can silently discard a real lead (discards are now logged)? A friendly page for an expired form (419) instead of the bare error? Reset the "Sending…" state if a visitor stops the page? New `lead_form` and `leads` uz/ru texts need a native-speaker check.
- 2026-11-05 — Deploy notes for leads: set `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_IDS`, a correct `APP_URL` (the Telegram admin link), and `TRUSTED_PROXIES` if behind a proxy or Cloudflare (otherwise all visitors share one IP and the limit of 5 locks everyone out). Needs a queue worker or cron `queue:work --stop-when-empty`. `$tries = 3` means the 300 s backoff is never used.
- 2026-11-05 — Static pages, for the owner. Does RSG sell Auto-ID hardware, or only set it up and repair it (home hero "supply", "Pick hardware", "Request a price")? Does it really work with ESL, kiosks and RFID readers from the `hardware_types` seed? May the hero keep "shops, warehouses, restaurants and pharmacies"? May "Frontol" and "Claude AI" be named publicly; does the badge also go on Docs AI and Guard? Which roadmap phase is RSG Kiosk in? Which startup statuses are confirmed? What does each Auto-ID package include; is it OK live with one-line texts? Support scope and repair terms (brands, warranty, service area)? Pilot partner terms? Header CTA on home and contact: red (home.md) or ghost (pages.md)? Partner strip, trust and FAQ stay out until vendors, proof and answers are confirmed. Hardware anchors use the bare slug, so a type slugged `service`, `packages` or `hardware` would clash. New uz/ru texts in `home`, `services`, `auto_id`, `startup` need a native-speaker check. Font subsetting is still open: no tool available.
- 2026-11-05 — SEO. A 1200×630 social image is needed (non-product pages use the square logo). Does WebP work for product `og:image` in Telegram previews? Should a product with an empty translation stay in that locale's sitemap? Is there a staging host (robots.txt names production)? Active category with no products is indexable but not in the sitemap: noindex it? `?page=2` hreflang points to page 1. Admin language comes only from `Accept-Language`: OK? Add JSON-LD later (Organization, WebSite, BreadcrumbList, SoftwareApplication) once contacts are real. Server must redirect http to https and other hosts to `soft.rsg.uz`, and pass `/sitemap.xml` to Laravel. Set `APP_URL=https://soft.rsg.uz` (product images in `og:image` use it). uz `HardwareTypeSeeder` names use ASCII apostrophes. Thin descriptions for contact, solutions and vendors (29–86 chars). Native check: uz apostrophe after Latin acronyms ("POSʻdan"), "Markirovka", "oy dan"; ru "ТСД" vs "PDA", "Видение", "Стать пилотом", plural in validation. `CatalogThumbnailsTest` failed once in a full run, then passed: watch it.
- 2026-11-06 — MoySklad partner checklist audit: about 79 of 150 after the fixes (estimate), see `.claude/docs/moysklad-checklist-audit.md`. Added: site search (`/{locale}/search`, compares in PHP, noindex, no typo tolerance), standalone 404 page, phone mask and instant validation in the lead form, optional fields collapsed, breadcrumbs on contact, inert logo on home, visited colour for text links, gzip and cache rules in `public/.htaccess` (not tried on Apache). Not done: other browsers, logo descriptor (needs partner status). Contacts moved to the admin (2026-11-06): `/admin/settings`, table `site_settings`, `App\Services\SiteContacts`, cached for an hour and cleared on save; empty fields are hidden and placeholders removed. `php artisan admin:create` asks for the login in the terminal, so `ADMIN_*` in `.env` is no longer needed. The login itself, the settings screen in a real browser and real data are not checked.
- 2026-11-06 — Owner: for the demo, the MoySklad values and texts need no check. This doesn't cover the real launch. Added on that basis: Corporate plan (licence `subscription` assumed; 10 users and 5 stores from a possibly outdated source, shown as limits), 1C and banks (availability in Uzbekistan unconfirmed). Integration names aren't translated, so "Банки" shows in Russian on uz and en pages (the note under it is translated).
- 2026-11-06 — MoySklad added on owner's request: `MoySkladSeeder` (not in `DatabaseSeeder`, images in `database/seeders/moysklad/images`), price on request, 8 images. Temporary, owner to confirm: vendor name "MoySklad", market `global`, partner level `reseller`, category `erp`. Left out until confirmed: logo, country, websites, platforms, languages, compare values, fiscal register, online store CMS. The rest of the questions are in `content/moysklad/texts-draft.md` §5. Image rights and Russian screenshots with rubles are still unconfirmed.
- 2026-11-05 — Uzbek body text: the apostrophe in `POS'dan`, `do'kon`, `ko'rish` shows with a wide gap in IBM Plex Sans (home hero, buttons). Headings look fine. Check the character and glyph with a native speaker?
- 2026-11-09 — Privacy policy page added: `/{locale}/privacy` (route `privacy`), text and "last updated" date edited at `/admin/privacy` (columns `privacy_policy`, `privacy_updated_at` in `site_settings`). Plain text, paragraphs split by blank lines, printed escaped. The policy text itself must come from the owner: none was written. Until it has text in at least one language the page is 404, it is not in the sitemap, and the footer and lead form consent have no link (the placeholder is gone). An empty language shows the default (uz) text, then any filled language. Indexed (no other legal pages use noindex). Owner: is a lawyer-reviewed text needed in all three languages, and should the consent text name the data controller and purpose? New uz/ru strings (`ui.privacy`, `admin.privacy`, `lead_form.consent.privacy_link`) need a native-speaker check.
- 2026-11-06 — Hosting: shared (owner). Provider, SSH, cron and symlinks are still to confirm: see the list at the top of `deploy.md`. Who sets up backups? Local SQLite is migrated (16 of 16, 2026-11-05) but empty: no admin user or catalog data until seeded. Skill `lead-to-telegram` says cron runs `schedule:run`, but nothing is scheduled: the guide runs `queue:work` from cron directly.
- 2026-11-30 — Owner: RSG SOFT does not sell POS or barcode equipment; it services it and writes integrations and drivers. This closes the 2026-11-05 question "does RSG sell Auto-ID hardware". Done (1029 tests): home hero, home Auto-ID block (the "Pick hardware" and "Request a price" buttons are gone) and the Auto-ID page reworded in uz/ru/en; the packages block is replaced by "Integrations and drivers" (`#integration`, source `auto_id_integration`); product page link is now "Equipment setup and integration" (`catalog.product.hardware_service`). Kept on owner's word: hardware types list, "Compatible hardware" on product pages, menu name "Auto-ID". Still open: which device types, brands and systems RSG integrates and writes drivers for (texts are general, a local-only placeholder marks the spot); ESL, kiosk and RFID in the `hardware_types` seed; new uz/ru texts need a native-speaker check. Not checked in a browser. QA passed with notes; follow-ups done: design specs (`catalog.md`, `home.md` §4.7, `pages.md`) updated, ru wording "Штрихкодное и кассовое оборудование", uz apostrophes fixed in `HardwareTypeSeeder` (existing databases keep the old names until the seeder is re-run, which also resets names edited in the admin).
- 2026-11-03 — Hosting: `SESSION_DRIVER=database` needs the sessions table migrated there.
- 2026-11-03 — Uzbek translations in Stage 2 seeders and `lang/uz/{enums,price}.php` need native-speaker check (price word order "1 200 000 so'm / oy dan" likely awkward).
