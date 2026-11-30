# Public catalog spec (Stage 4)

Status: draft v1, 2026-11-04 (ui-ux-designer). For `frontend-blade`, `laravel-backend`, `content-i18n`, `qa-reviewer`.
Depends on: `direction.md`, `home.md` (§4.4 card summary, §4.2 logo tile), `rsg-design-system` skill, `.claude/skills/software-catalog/SKILL.md`, requirements §4 and §6, roadmap Stage 4 notes.
Mockup: `.claude/docs/design/mockups/catalog.html` (card variants at the narrowest width, filter sheet, tray, compare table at 360px).
The owner's style-reference library (`design-inspiration` skill) is empty, so this spec follows `direction.md` only.

**Build parts** (the owner approves each after the previous one):

| Part | Scope | Spec sections | Criteria |
|---|---|---|---|
| 1 | Product card, solutions list, category pages, thumbnails, compare toggle and tray | §2, §3, §4, §7.6 | §9.1 |
| 2 | Product page, `/go/{slug}` | §5 | §9.2 |
| 3 | Vendor list, vendor page | §6 | §9.3 |
| 4 | Compare page | §7 | §9.4 |

---

## 1. Goal and audience

**Job of the catalog:** let an owner or IT manager of a shop, warehouse, restaurant or pharmacy find software that fits, understand what it costs or how to find out, and take one next step with RSG. Requirements §1: "find the right software, compare, and request a demo or price".

| Visitor | Arrives at | Needs | Next step |
|---|---|---|---|
| Cold | List, category | "What exists for a shop like mine?" Plain category rail, industry and size filters | Ask us to find software (`consultation`) |
| Warm | List, compare | Price guidance, compare up to 3, vendor trust | Compare, Request a price |
| Hot | Product page (search, home, link) | Fast contact | Request a demo |

Reality to design for: **the catalog launches with very few products** (MoySklad is the first). Every layout must look intentional with 1 product, 1 vendor and sparse data, not only with 24. See §4.4 (filter groups hide themselves) and §5 (sections hide themselves).

---

## 2. Shared rules (all parts)

### 2.1 Routes and URLs
| Route name | URL |
|---|---|
| `solutions.index` | `/{locale}/solutions` |
| `solutions.category` | `/{locale}/solutions/{category}` |
| `products.show` | `/{locale}/products/{slug}` |
| `products.go` | `/{locale}/go/{slug}` |
| `vendors.index`, `vendors.show` | `/{locale}/vendors`, `/{locale}/vendors/{slug}` |
| `compare` | `/{locale}/compare?p=a,b,c` |

Register all of these in part 1, with `pages.stub` for the pages not built yet, so card, Try and tray links resolve from the start.

### 2.2 Lead links until Stage 5
Every lead CTA is a plain link to the contact page. Build them in one helper (`App\Support\LeadLink` or similar) so Stage 5 changes one place.

`/{locale}/contact?type={demo|price|consultation}&source={source}&product={slug}&edition={slug}&vendor={slug}` (empty keys left out).

| `source` | Where | `type` |
|---|---|---|
| `catalog_empty` | Empty state "Ask us to find software" | `consultation` |
| `catalog_help` | "Can't choose?" band under the results | `consultation` |
| `card_ask` | Card, `coming_soon` | `consultation` |
| `card_price` | Card, `price_display = hidden` | `price` |
| `product_hero` | Product hero | `demo` / `consultation` (see §5.3) |
| `product_hero_price` | Product hero, second button | `price` |
| `product_plan` | Plan card (adds `edition`) | `price` / `consultation` |
| `product_sticky`, `product_sticky_price` | Phone sticky bar | as hero |
| `product_final` | Final CTA band | as hero |
| `product_header` | Header CTA on the product page | as hero |
| `vendor_page` | Vendor hero (adds `vendor`) | `consultation` |
| `compare_column` | Compare column (adds `product`) | `demo` / `consultation` |
| `compare_help` | Under the compare table | `consultation` |

`LocaleUrls` drops query strings. The language switcher must keep a whitelist (see §2.8), including these keys on `contact`, or a user who switches language loses the product.

### 2.3 One primary per view
- **Red buttons never appear on product cards.** A grid shows many cards in one view; all card actions are ghost or text.
- On a page, red means "talk to RSG" and it never leaves the site. Anything that leaves the site is ghost with an external icon.
- Product page at md+: the header CTA is ghost, not red, and takes the product's label (§5.3), because the hero already holds the page's red button.
- On phones the sticky bar is red too, so **every in-page block with a red button carries `data-hide-mobile-cta`**: hero CTAs, help bands, empty states, the recommended plan card, the final band.
- Not CTAs, so not counted: the active state of the rail chip, the language pill and the current page number.

### 2.4 Data safety (public pages)
- Never output `referral_url`, `revenue_share_percent`, `commercial_notes` or a sales-model label in HTML, `data-*` attributes, JSON or JS. The public difference between sales models is only the Try button. `revenue_share` looks exactly like `license_resale`.
- All catalog reads through `CatalogCache::remember()` / `key()` and `Product::published()`.
- Prices only through `PriceFormatter`. Nothing is computed. **The card shows the product-level price only**; it does not derive a "from" out of editions (skill rule "never compute prices"), so the `editions` eager load mentioned in the skill is not needed on the list.
- `PriceFormatter::forEdition` does not check product status. For `coming_soon`, the page must not call it at all (§5.5).
- Unknown data is left out, never guessed. An empty array or null renders nothing on cards and product pages; only the compare table shows "—".
- `[DEMO]` strings stay as stored. `[PLACEHOLDER]` never appears in a production view.

### 2.5 Token proposal (one addition)
| Token (new) | Light | Dark | Use |
|---|---|---|---|
| `--rsg-plate` (`bg-plate`) | `#ffffff` | `#ffffff` | Light plate behind vendor logos only. Many logos have dark text on transparency and vanish on the dark surface. |

Everything else uses existing tokens. Reminders: red text is `text-red-text`, never `text-red`; primary fills are `bg-red-fill`. Native checkbox borders use `--rsg-muted`, because `--rsg-line` is below 3:1 for a control boundary in dark theme. Checkboxes use `accent-color: var(--rsg-red-fill)`.

`.panel-dark`, already proposed in `direction.md` §3, is needed for the product final CTA band. Promote it now (rename or alias `.hero-tech`).

### 2.6 Thumbnails (GD at upload, no new package)
Source images vary a lot: the eight approved MoySklad files run from 458×298 to 1437×738, ratios 1.41 to 1.95, and `6.png` has a transparent background. So:

- **Fit inside the box, never crop, never upscale.** Display is always a fixed-ratio stage with `object-contain`.
- Always write **all** variants at upload, capped at source size. A 458px source gets a 458px-wide `-800.webp`. File names stay predictable, so no database column or disk check is needed.
- WebP (GD on this PHP has WebP support; confirm on hosting), quality 80. `imagepalettetotruecolor`, `imagealphablending(false)`, `imagesavealpha(true)` so transparency survives.
- If GD fails: log a warning, keep the original, do not fail the admin save.

| Variant | Fit box | Stage ratio | Used for |
|---|---|---|---|
| `-200.webp` | 200×113 | 16:9 | Gallery thumbs (96×54 CSS) |
| `-480.webp` | 480×270 | 16:9 | Card at 1x |
| `-800.webp` | 800×450 | 16:9 | Card at 2x and on phones, gallery on phones |
| `-1280.webp` | 1280×720 | 16:9 | Gallery main at lg, lightbox |
| Logo `-360.webp` | 360×96 | free | Vendor logos, all sizes (quality 90) |

- Path: `products/{id}/images/thumbs/{basename}-{width}.webp`, logos `{logo dir}/thumbs/{basename}-360.webp`.
- Removing one image in admin must also delete its variants. Force delete already removes the product folder.
- Add an artisan command that generates variants for existing files, for the demo seeder and any images uploaded before this change.

`sizes` values:
- List and category: `(min-width:1160px) 277px, (min-width:1000px) 344px, (min-width:700px) 326px, calc(100vw - 32px)`
- Three-column grids without sidebar (vendor page, home): `(min-width:1000px) 365px, (min-width:700px) 326px, calc(100vw - 32px)`
- Gallery main: `(min-width:1000px) 603px, calc(100vw - 32px)`

### 2.7 New and changed components
| Component | Notes |
|---|---|
| `x-product-card` | §3. Props: `product`, `compare` (default true, home passes false), `index` (image priority), `sizes` |
| `x-price-line` | §3.3 |
| `x-compare-toggle` | §7.6 |
| `x-compare-tray` | §7.6 |
| `x-breadcrumbs` | `<nav aria-label>` + `<ol>`, `tag` style in sentence case, links `min-h-12`, last item `aria-current="page"` (text, not a link). Wraps. |
| `x-category-rail` | §4.3 |
| `x-filter-panel`, `x-filter-group`, `x-active-filters` | §4.4, §4.5, §4.7 |
| `x-empty-state` | Icon, h2 or h3, text, up to 2 actions |
| `x-partner-badge` | §6.1 |
| `x-vendor-card` | §6.2 |
| `x-feature-value` | §7.3, shared by product page and compare |
| `x-gallery` | §5.4 |
| `resources/views/vendor/pagination/rsg.blade.php` | §4.8 |
| `x-status-pill` (change) | Add `coming_soon`: `border border-line bg-surface text-muted`, text from `enums.product_status.coming_soon`. The `bg-surface` keeps it legible over images. |
| `x-layouts.app` (change) | Props `robots`, `canonical`, `headerCta` (`label`, `href`, `variant`); named slot `mobileCta` replacing the default sticky bar. Keep `data-mobile-cta` on whatever renders. |

JS: one file `resources/js/catalog.js` imported from `app.js`, vanilla, no library, target under 3 KB gzip. Three modules: filter sheet, compare store and tray, gallery.

Bands: this is a data area, not a landing page. **No `panel` on list, category, vendor or compare pages.** The product page uses one, for the final CTA.

Page headers use a smaller h1 than the home hero, because they sit on top of data: `text-[2.15rem] md:text-[2.5rem] lg:text-[3rem]`.

### 2.8 Head and language switcher
- Filtered or sorted list URLs: `<meta name="robots" content="noindex,follow">` and canonical to the unfiltered list or category page. Paginated unfiltered pages (`?page=2`) stay indexable with a self-canonical.
- `hreflang` alternates stay clean (no query) and page-aware; the **language switcher** keeps a whitelist of query keys: `size, deployment, platform, vendor, industry, market, priced, sort, page, p, type, source, product, edition`. `LocaleUrls::forCurrentRoute()` serves both today and needs splitting.
- Compare: `noindex,follow`, canonical `/{locale}/compare`.
- Structured data (`BreadcrumbList`, product schema) is Stage 7. Do not emit an `offers` block for "on request".

---

## 3. Product card (`x-product-card`)

The single card for software everywhere. This section is the authority; `home.md` §4.4 is its summary. Two refinements to that summary, both forced by narrow columns and real strings: the tagline clamps at **3 lines**, not 2 (at the 245px text width two lines hold about 64 characters, which cuts the MoySklad tagline in half), and platforms are **text chips**, not icons (brand marks add weight and legal questions for no gain).

### 3.1 Anatomy (top to bottom)
```
<li> article.product-card  (x-card, p-0 gap-0, relative, h-full)
  Media stage   16:9, image or fallback, status pill top-left
  Body          p-4, flex column gap-2, flex-1
    Meta row    vendor (logo or tag) · category tag
    h3 > a      product name, stretched link
    Tagline     text-[0.92rem] leading-[1.45] muted, line-clamp-3
    Chips       deployment, platforms, languages
    Foot        mt-auto, border-t border-line, pt-2
      Price line
      Actions   Details + Try/… + Compare
```

| Field | Source | Rule |
|---|---|---|
| Image | First `images` row (eager load one) | `-480` + `-800` srcset, `alt=""` because the name follows; `<img>` is `absolute inset-0 size-full object-contain` (a plain in-flow image can push the aspect box and crop). Stage background `bg-bg`, `[.band-surface_&]:bg-surface`, `border-b border-line`, `rounded-t-[11px] overflow-hidden`. Do not put `overflow-hidden` on the card: it would clip the focus outline. |
| Vendor | `vendor.logo` + `vendor.name` | Logo `h-8 w-auto max-w-[120px]` on `bg-plate rounded-md px-1.5` with `alt="{name}"`; no logo: name as `tag`. |
| Category | `category.name` | `tag`. Not a link (the stretched link covers it). |
| Name | `name`, untranslated | `h3`. `overflow-wrap:anywhere`. Never clamped: the name is the one field the visitor must read in full. |
| Tagline | Translated | Up to 120 characters, full text stays in the DOM. Missing in this locale: fall back and set `lang` on the element. Empty everywhere: omit. |
| Chips | `deployment`, `platforms`, `ui_languages` | Non-interactive `<ul>`, mono `0.7rem`, `border-line`, `rounded-full px-2`. Deployment all; platforms first 3 then `+N` (sr text "N more"); languages one chip `UZ RU EN`, uppercase ISO codes, only `uz ru en` plus `+N`. Each list empty: nothing rendered, no "—". |
| Price | `PriceFormatter::forProduct` | §3.3 |
| Actions | Status and sales model | §3.4 |

Eager load: `vendor`, `category`, first image. No partner level on the card (level lives on the vendor card and vendor page). No sales model anywhere.

Grid: `<ul>` of `<li>` with `grid` and `items-stretch`. Equal heights come from `h-full` and the foot's `mt-auto`, so Details and Compare line up across a row.

### 3.2 Whole-card click, one tab stop
- The `h3 > a` is the stretched link: `a::after { position:absolute; inset:0; border-radius:12px }`, card `relative`.
- Focus: `a:focus-visible { outline:0 }`, `a:focus-visible::after { outline:2px solid var(--rsg-red); outline-offset:3px }`.
- "Details" is **visual only**: `<span aria-hidden="true">` styled as ghost button. It looks like a button, the overlay catches the tap, and keyboard users do not tab twice to the same URL per card.
- Real controls in the card sit above the overlay: `relative z-10` (Try link, price/ask link, compare label).

### 3.3 Price line (`x-price-line`)
`<p class="font-mono text-[0.88rem] leading-[1.4] tabular-nums">`. Wraps to 2 lines if it must, never truncates. Reserves one line (`min-h-[1.4em]`).

| `PriceTag` / case | Display | Style |
|---|---|---|
| `From`, UZS | ru `от 1 200 000 сум / месяц`, uz `1 200 000 so'm / oy dan`, en `from 1 200 000 UZS / month` | `font-medium text-ink` |
| `From`, USD | `from $1,200 / month` | same |
| `From`, `one_time` | ru `от 1 200 000 сум / бессрочная лицензия` (2 lines on narrow cards, checked in the mockup) | same |
| `From`, no period | `from 1 200 000 UZS` | same |
| `Exact` | Editions only (plan cards) | same |
| `OnRequest` | "Price on request" | `font-normal text-muted`, so a real price stands out |
| `Free` | "Free". Editions only today; render it if it ever reaches the card | `font-medium text-ok-text` |
| `Hidden`, `active` | Formatter gives nothing: render a text link "Request a price" (`card_price`) | Link, `min-h-12`, `relative z-10`, underlined |
| `Hidden`, `coming_soon` | Text link "Ask" (`card_ask`) | Same |

Do not hard-code the format; call `->text()`. One fix for `laravel-backend`: amounts use plain spaces, so `1 200 000` can break across lines. Use U+00A0 inside the number in `PriceTag::formattedAmount()` and update the tests that compare the string.

### 3.4 Variants and actions
Status is checked first, then the sales model. `Details` is always there.

| Variant | Stage | Price slot | Actions row |
|---|---|---|---|
| `active`, `license_resale` | Normal | Price | Details · Compare |
| `active`, `revenue_share` | Normal | Price | Details · Compare (identical to licence) |
| `active`, `referral` | Normal | Price | **Try ↗** (real ghost link) · Details · Compare |
| `active`, price hidden | Normal | "Request a price" link | Details · Compare |
| `coming_soon`, any model | Pill "Coming soon" top-left, `absolute top-2 left-2` | "Ask" link, no price | Details · Compare. No Try, no price request. |

Try link: `href="{{ route('products.go', slug) }}" rel="sponsored nofollow noopener" target="_blank"`, external-arrow icon (`aria-hidden`), sr text "(opens in a new tab)".

Actions row: `flex flex-wrap items-center gap-x-2 gap-y-1`. Buttons `flex-1 px-4`. Checked at the narrowest column (245px of text width, uz "Batafsil" + "Solishtirish", ru "Подробнее" + "Сравнить"): both fit one row. Referral cards take two rows at that width: Try full width, then Details + Compare.

Home passes `:compare="false"`: Details alone (per `home.md`), plus Try where it applies.

### 3.5 States
| State | Look |
|---|---|
| Default | `bg-surface border-line`. On `.band-surface`: `bg-bg` (x-card does this) |
| Hover (pointer) | `border-red`, Details border `border-ink`. No lift, no shadow. 150ms under `motion-safe`; reduced: instant |
| Focus-visible | Outline on the stretched overlay (§3.2) |
| Active | No change to the card; native press on the link |
| In compare | Tick + `border-red` + `box-shadow: 0 0 0 1px var(--rsg-red)`. Tailwind: `data-[in-compare]:…`, set by JS. Box-shadow means no layout shift. Colour is not the only signal: the tick is. Label stays "Compare" |
| Compare limit reached | Checkbox stays enabled and unticked; tick is reverted and the tray explains (§7.6). No opacity change, no `disabled`: a disabled control can't explain itself |
| No image | Stage keeps 16:9 so cards align. Background: dot grid (`radial-gradient` with `--rsg-muted` at 35%, 16px). Centre: vendor logo on `bg-plate` (`max-h-10 max-w-[140px]`). No logo: two-letter monogram from the product name, mono 1.6rem, `text-muted`, `aria-hidden` |
| Image fails to load | Same fallback. One delegated `error` listener (capture phase) on `.product-card img` sets `data-failed` on the stage |
| Long name | Wraps, card grows, row stretches. Tested in the mockup with a 4-line Russian name |
| Long vendor name | Meta row wraps; category moves under it |
| Loading | n/a, server-rendered. The 16:9 box prevents layout shift |
| Disabled / error | n/a |
| Dark theme | Transparent images (`6.png`) sit on the stage background. Vendor logos sit on `bg-plate` |

Images: `loading="lazy" decoding="async"`, except the first 3 cards of a list (`index < 3`), which omit `lazy`; `index === 0` gets `fetchpriority="high"`.

Note on the approved images: `5.jpg` and `7.png` read well at card size; `9.png` is an illustration with only the МойСклад logo, no interface text or rubles (owner question 1 in §12).

### 3.6 Responsive
| Width | Columns | Card width |
|---|---|---|
| 360 | 1 | 328 |
| 700 | 2 | 326 |
| 1000, list (sidebar) | 2 | 344 |
| 1160, list (sidebar) | 3 (`min-[1160px]:grid-cols-3`) | 277 |
| 1000+, no sidebar | 3 | 312–365 |

Gap `gap-3` phone, `gap-4` up. 12 items per page fills every row at 1, 2 and 3 columns.

---

## 4. Solutions list and category page

### 4.1 Section order
| # | Block | Band | Job |
|---|---|---|---|
| 1 | Breadcrumbs | bg | Orientation, checklist item |
| 2 | Page header (eyebrow, h1, lead or category intro) | bg | What this page is |
| 3 | Category rail | bg | First and easiest decision, visible on phones |
| 4 | Filters + results (`#results`) | bg | The work |
| 5 | "Can't choose?" band | surface | Cold and stuck visitors get a person. The one primary in this view |

Global sticky CTA stays on phones and is hidden while block 5 is on screen (`data-hide-mobile-cta`), and replaced by the tray when the tray has items (§7.6).

### 4.2 Page header
- List: eyebrow `// Catalog`, h1 "Solutions", lead one sentence (§8).
- Category: eyebrow `// Solutions`, h1 category name, intro = `category.description` (`max-w-[62ch] text-muted`). Empty description: omit it, no filler. Intro text is plain, all of it visible: it is the SEO text of the page.
- Parent category page shows products of the category **and its children** (confirm in `laravel-backend`). Inactive category, or one with an inactive parent: 404.

### 4.3 Category rail (`x-category-rail`)
Category is the one filter that is **navigation**, so it is not in the filter panel. Links, one row: `All` + top-level categories having at least 1 published product, `sort_order`.

- `<nav aria-label="Categories">`, `<ul class="flex gap-2 overflow-x-auto">`, chips `min-h-12 px-3.5 rounded-full border border-line bg-surface font-mono text-[0.8rem] whitespace-nowrap`. No wrap, so the rail never pushes results down on phones; at lg it wraps. The row scrolls natively; focused chips scroll into view.
- Current: `aria-current="page"`, `bg-red-fill text-red-ink border-transparent`. Hover: `border-ink`. Focus: global ring.
- On a category with children, a second rail under the intro lists its children. A child page marks its parent in rail 1 and itself in rail 2.
- Links keep the other active filters and drop `page`.
- `?category=pos` on the index (the skill's URL form) redirects 301 to `/solutions/pos`, keeping the other params.
- Only `All` would show (one category or none): do not render the rail.

### 4.4 Filter panel
A real `<form method="get" action="{current list URL}#results" id="filter-form">`. The `#results` fragment lands the reload on the results, not at the top of a long header. A single form node serves desktop, sheet and no-JS, so ids are never duplicated.

**Groups, in this order** (buyers think about their business first, about technology second):

| Group | Param | Control | Query |
|---|---|---|---|
| Industry | `industry[]` | Checkboxes | `whereHas` |
| Business size | `size[]` | Checkboxes | `whereJsonContains` |
| Deployment | `deployment[]` | Checkboxes | `whereJsonContains` |
| Platform | `platform[]` | Checkboxes | `whereJsonContains` |
| Vendor | `vendor[]` | Checkboxes; list `max-h-64 overflow-y-auto` above 8 | `whereIn` by slug |
| Local or global | `market[]` | Checkboxes (`enums.market.*`) | via `vendor.market` |
| Price | `priced=1` | Single checkbox "With a published price" | `price_display = from_price`, `price_from > 0`, status `active` |

- **OR inside a group, AND between groups.** Accept scalar or array for every param, because home links use `?industry=retail`. Unknown values are ignored silently; they never 500 and never create a chip.
- Sort travels in a hidden input when not default. Applying filters drops `page`.
- **Explicit apply, no auto-submit.** A checkbox that reloads the page breaks WCAG 3.2.2 and loses focus, and the explicit button is what works without JS. Desktop: "Apply" under the groups, `sticky bottom-0` inside the panel. Sheet: "Show results".
- Option source: only values with at least 1 published product in the current context (category), cached through `CatalogCache`. Enum options come in enum order, others in `sort_order`.
- **A group renders only with 2 or more options.** One option filters nothing. With no group left (a one-product catalog), the panel and the Filters button are not rendered and the grid goes full width at 3 columns. An active value from the URL still shows as a chip.
- Per-option counts: not in v1 (the skill says optional).

Options: `<label class="flex min-h-12 items-center gap-3">` + native `<input type=checkbox>` size 20px. Each group, at every width, is a native `<details>` with the group name in `<summary>` (`min-h-12`, mono count of ticked options) around a `<fieldset>` with an sr-only `<legend>`. Server-rendered `open` on the first two groups and on any group with a selection, so nothing active is ever collapsed.

Option states: default, hover (`text-red-text` on label), focus-visible (ring on input), checked (accent colour), disabled: not used.

Layout at lg: `grid grid-cols-[240px_minmax(0,1fr)] gap-6`. Panel on the left, not sticky (groups can exceed the viewport).

### 4.5 Toolbar, count, chips
Above the grid, inside `<section id="results" tabindex="-1">`, in this order:

1. **Row 1:** `Filters` button (below lg only) + result count.
   - Button: ghost, sliders icon, `Filters` plus `· 2` when active. It is a **link** `href="#filters"`. JS adds `aria-haspopup="dialog"` and opens the sheet instead (`preventDefault`). Without JS it jumps to the panel.
   - Count: `<p class="font-mono text-[0.88rem]">`: "24 solutions" via `trans_choice`. It renders after reload, so no live region is needed.
2. **Sort:** a row of 3 links, not a select, so no JS and no 3.2.2 problem. `<nav aria-label="Sort">`, visible `tag` label "Sort" at md+. Links `min-h-12`, mono `0.8rem`. Current `aria-current="true"`, `text-ink font-medium border-b-2 border-red`; others `text-muted`. Each link keeps filters and drops `page`, with `#results`. At lg it sits on the right end of row 1.
3. **Active chips:** one link per active value. `<ul class="flex flex-wrap gap-2">`; chip `min-h-12 px-3.5 rounded-full border-line bg-surface font-mono text-[0.8rem]`, label + × icon, `aria-label="Remove filter: Cloud"`. Each `href` is the current URL without that value. Last item: text link "Reset filters" (to the bare list or category URL). Hidden with no active filters. Wraps, no horizontal scroll: a filter you can't see is a filter you forget.

Category is never a chip; it is the page.

### 4.6 Sort
| `sort` | Label | Order |
|---|---|---|
| `featured` (default, left out of the URL) | Featured | `status = active` first, `is_featured` desc, `sort_order` asc, name asc |
| `name` | Name | Name asc, case-insensitive, id as tie-break |
| `price` | Price | Priced ascending, then unpriced (see below) |

**Price sort, buckets in this order:**
1. `active`, valid price, **UZS**: `price_from` asc.
2. `active`, valid price, **USD**: `price_from` asc.
3. `active`, `on_request` (including `from_price` with no valid price, which the formatter shows as on request).
4. `active`, `hidden`.
5. `coming_soon`.

Inside 3–5: featured order. Reasons: unpriced products go last, never first, because a blank is not "cheap". Currencies stay separate because there is no exchange rate and we never compute prices. Period is ignored: the card shows it, and normalising month against one-time would be computing. Ascending only in v1.

### 4.7 Mobile bottom sheet (below 1000px)
Native `<dialog>` with `showModal()`, no library. It brings the focus trap, Escape, top-layer stacking, inert background, `::backdrop` and focus return for free. On Chromium for Android the system back gesture closes it too.

```
<aside id="filters">  <form id="filter-form">…</form>  </aside>
<dialog id="filter-sheet" aria-labelledby="filter-sheet-title">
  <header> <h2 id=…>Filters</h2> <button data-sheet-close aria-label="Close filters">×</button> </header>
  <div data-sheet-body></div>
  <footer> Reset link · Show results </footer>
</dialog>
```

**Behaviour**
- Open: move the form node into `[data-sheet-body]`, then `showModal()`. Focus lands on the close button. Close: return the form to `#filters`. The footer's "Show results" uses `form="filter-form"`; the panel's own Apply button is hidden inside the sheet (`[data-sheet-body] [data-apply] { display:none }`).
- Closes on: × button, Escape, tap on the backdrop (`event.target === dialog`), Android back.
- **Closing without applying discards changes:** call `form.reset()`, which returns to the server-rendered ticks. The sheet never lies about what is applied.
- "Reset" is a link to the bare URL. It applies immediately.
- Focus returns to the Filters control on close (native).
- `matchMedia('(min-width:1000px)')` change while open: close, return the form.
- Page scroll lock: `html:has(dialog[open]) { overflow:hidden }`.

**Look**
- `fixed inset-x-0 bottom-0 m-0 w-full max-w-none max-h-[85dvh] rounded-t-2xl bg-surface p-0` flex column. At 700–999: `max-w-[560px] mx-auto`.
- Header: `min-h-12`, title `font-display`, border-bottom. Body: `overflow-y-auto overscroll-contain px-4`, groups as `<details>` with a mono count of ticked options in the summary. Footer: `grid grid-cols-[1fr_2fr] gap-2 border-t p-3 pb-[calc(12px+env(safe-area-inset-bottom))]`.
- Backdrop `rgb(23 21 26 / .55)`.
- No drag handle: nothing is draggable, and a handle would promise it.
- Motion: `@media (prefers-reduced-motion:no-preference)`: `translateY(100%) → 0` over 200ms on open, backdrop fade 150ms. Reduced: appears at once. No exit animation.

**No-JS fallback.** `html.js` is set before paint by the existing inline script.
- Below lg, `html.js #filters { display:none }`. Without JS the panel is visible.
- Results and panel share a flex column, panel `order-last` below lg, so no-JS phone users see results first. The Filters link jumps to `#filters`. Form submit, chips, sort and pagination all work with no JS. All `<details>` groups render as usual.
- The Compare toggle and tray do not render (§7.6).

### 4.8 Pagination
12 per page, `withQueryString()`, `fragment('results')`.
- `<nav aria-label="Pagination">`, custom view. Numbered links `size-12`, mono, `border-line`; current `aria-current="page"`, `bg-red-fill text-red-ink`. Prev and next as icon links with sr text; disabled ends render as `<span aria-disabled="true">` with `text-muted`.
- 360: prev, "2 / 5" mono, next. 700+: numbers with `…`.
- One page: not rendered. `?page=` past the end: 302 to the last page.
- Laravel's strings are English only (roadmap open question), so use `catalog.pagination.*` keys.

### 4.9 Empty states (`x-empty-state`)
| Case | Heading | Actions |
|---|---|---|
| Filters give 0 results | "Nothing matches these filters" | Ghost **Reset filters** + primary **Ask us to find software** (`catalog_empty`) |
| Category has 0 products, no filters | "We are still adding solutions here" | Primary **Ask us to find software**; ghost link "All solutions" |
| Catalog has 0 products | Same text, no ghost link | Primary only |

Chips stay above the empty state so the user sees what caused it and can remove one. The "Can't choose?" band is not rendered when the empty state is on screen (same CTA twice). Icon: line magnifier, `text-muted`, static. Card `border-dashed`, centred, `py-10`.

### 4.10 "Can't choose?" band
`surface` band. h2, one sentence, primary "Get a consultation" (`catalog_help`). `data-hide-mobile-cta`. Text in §8. Contact and response-time facts: `[PLACEHOLDER]` only, nothing invented.

### 4.11 Responsive
| Width | Layout |
|---|---|
| 360 | One column. Header compact: `py-6`. Rail scrolls. Toolbar stacked. Sheet for filters. 1 column of cards. The first card's top is visible at 360×640. |
| 700 | 2 columns. Sheet centred, 560 wide. Count and sort on one row. |
| 1000 | Panel 240 + 2 columns. Rail wraps. No Filters button, no sheet. |
| 1160 | Panel 240 + 3 columns (277 each). |

Loading: none, server-rendered. Motion: only the sheet and hover. Nothing else animates.

---

## 5. Product page

**Goal:** answer "is this right for me, what does it cost, who sets it up" and give one clear ask. Reference content: `content/moysklad/texts-draft.md`. It has **one plan, no features rows, no video, no brochure, no logo yet**, so a page with mostly hidden sections must still look complete.

### 5.1 Section order
| # | Block | Band | Anchor | Renders when |
|---|---|---|---|---|
| 1 | Breadcrumbs (Home / Solutions / Category / Product) | surface | | Always |
| 2 | Hero + gallery | surface | | Always (gallery if images) |
| 3 | Jump nav | surface, `border-y` | | 3+ anchors exist |
| 4 | Overview: description | bg | `#overview` | `description` |
| 5 | Plans and prices | surface | `#plans` | Editions exist |
| 6 | Features by group | bg | `#features` | 1+ feature with a shown value |
| 7 | Where it fits: industries, integrations, hardware | surface | `#fit` | Any of the three |
| 8 | How we implement | bg | `#implementation` | Not `referral`, not `coming_soon` |
| 9 | Materials: brochure, video | surface | `#materials` | Either exists |
| 10 | Vendor card | bg | `#vendor` | Always |
| 11 | Final CTA | `.panel-dark` | | Always |

Hidden sections leave no gap and no jump link. Bands alternate after hiding: assign `bg`/`surface` in a loop over rendered sections, not per section. The final band stays `panel` (a panel next to bg or surface is fine; never two panels).

`draft`, `archived` and otherwise unpublished products: 404. `coming_soon`: full page, rules in §5.5.

### 5.2 Hero
Two columns at lg: `grid-cols-[0.9fr_1.1fr] gap-8`, text left, gallery right. Phone: text first, gallery after CTAs. No gallery: text column only, `max-w-[760px]`, with no placeholder art.

Hierarchy:
1. Meta: vendor (logo or `tag`, links to the vendor page), category `tag` link, status pill for `coming_soon`.
2. `h1` product name, sizes from §2.7, `overflow-wrap:anywhere`. A 40-character name takes about 3 lines on a phone, which still keeps the CTA above the fold.
3. Tagline: `text-[1.08rem] text-muted max-w-[62ch]`. Full, no clamp.
4. Chips: same as card, no cap. Business sizes added as text chips.
5. Price block: `x-price-line` at `text-[1.05rem]` under a `tag` label "Price".
6. CTA group, `data-hide-mobile-cta`.
7. Compare toggle (`x-compare-toggle`) and, once items exist, a text link "Compare (2)".

At 360×640 the primary CTA must be visible without scrolling.

### 5.3 CTA matrix (one primary per view)
| Case | Red (primary) | Ghost | Below |
|---|---|---|---|
| `active`, licence or revenue share | **Request a demo** (`demo`, `product_hero`) | Request a price (`price`, `product_hero_price`) | |
| `active`, `referral` | **Get a consultation** (`consultation`, `product_hero`) | **Try / Register ↗** via `/go/{slug}` | Note: "Registration happens on the vendor's site." |
| `coming_soon`, any model | **Ask about this product** (`consultation`) | none | |

**Why the red button stays the lead on referral products:** one rule across the site, red means "talk to RSG" and stays on the site. The roadmap asks for both actions; the lead is what reaches sales in Telegram, while the Try click leaves for good. Referral uses `consultation`, not `demo`: the vendor's own trial covers the demo, and RSG may not be able to give one. This is a default, owner question 2 in §12.

Try button: `rel="sponsored nofollow noopener" target="_blank"`, arrow icon, sr "(opens in a new tab)". Never a raw `referral_url`.

**Header at md+ (via `headerCta`):** same label and link as the hero primary, with `variant=ghost` and `source=product_header`. That gives desktop a persistent CTA (the requirement's "sticky Request demo/price") without a second red button.

**Phone sticky bar (via `mobileCta` slot, `data-mobile-cta`):**
`grid grid-cols-[1fr_auto] gap-2`, buttons `px-3` so the uz pair fits in 328px.

| Case | Left, red | Right, ghost |
|---|---|---|
| Licence | Request a demo | Price |
| Referral | Consultation (`ui.cta.consultation_short`) | Try ↗ |
| `coming_soon` | Ask about this product, full width | none |

It hides while the hero CTA group, the recommended plan or the final band is on screen (the existing observer). `min-h-12`, same 76px height.

### 5.4 Gallery (`x-gallery`)
- Main stage 16:9, `bg-bg border-line rounded-xl`, `object-contain`, full-size `<a href="{-1280}">` wrapping the image (works with no JS). `fetchpriority="high"`, no lazy: at lg this is the LCP element.
- Thumbs: 2+ images only. `<ul class="flex gap-2 overflow-x-auto">`, each a link/button 96×54 inside a `min-h-12` hit area, `border-line`, current `border-red` + `aria-current="true"`. Thumbs `loading="lazy"`.
- JS: thumb click swaps the main image (`srcset` and `alt`), no animation. Main click opens the lightbox.
- Lightbox: native `<dialog>`, image `max-h-[85dvh] object-contain`, prev/next buttons `size-12`, counter `2 / 8`, close button; Escape and backdrop close; arrow keys move; phone scroll-snap for swipe. Focus returns to the trigger. Motion: none (swap at once).
- Alt: `product_images.alt` for the locale; missing: `"{name}, {n}"`. Images keep their `sort_order`; first is the main image.
- No-JS: thumbs are links to the full image.
- Video is a link, never an embed (§5.9).
- States: one image (no thumbs, no counter), none (block not rendered), load failure (dot-grid stage, text alt).

### 5.5 `coming_soon` rules
- Pill in the hero. No price block, no plan prices, no "Request a price" anywhere, no Try, no sticky Price button.
- Plans section: name, description and includes only. `PriceFormatter::forEdition` is not called. Plan CTA is "Ask about this product".
- No How-we-implement block.
- `/go/{slug}` for it redirects to the product page.

### 5.6 Overview
`description` is entered in a plain textarea in admin (a rich-text editor is an open roadmap question). Render with Laravel's bundled `Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false])`: no new package, and the blank lines and `- ` bullets in the MoySklad draft work as written. New `.rich` class in `app.css` for `p`, `ul`, `li`, `strong`, `a` (the typography plugin would be a new dependency), `max-w-[68ch]`. Module names ("Sales", "Purchasing"…) come from this text; that is where the checklist's module description lives.

### 5.7 Plans (`#plans`)
Section header: eyebrow `// Plans`, h2 "Plans and prices".

Plan card = `x-card`; `is_recommended` = `highlight` plus `tag` "Recommended" in `text-red-text`.

Order inside a card: name (`h3`), license type `tag`, price (`x-price-line`, `forEdition`), description, limits row, includes (`<ul>` with check icons), CTA at the bottom (`mt-auto`).

- Limits row: `<dl>` mono `0.8rem`: users, stores, terminals. Null values omitted, never 0 and never "unlimited".
- CTA: "Request this plan" (`price`, `product_plan`, adds `edition`); `referral`: "Get a consultation". **Recommended plan's CTA is primary; all others ghost. No recommended plan: all ghost**. Free plan: same CTA.
- Layout: 1 plan → one full-width card, at md two inner columns (name, price, CTA left; limits and includes right), so a single plan (MoySklad) does not look like a stranded box. 2 plans → 2 columns at md. 3 plans → 1 column until lg, then 3 (this avoids a 2 + 1 orphan at tablet). 4 or more → 2 at md, 3 at lg, wrapping. No horizontal scroll.
- Under the cards: one muted line for service pricing `[PLACEHOLDER: implementation price note, owner]`, rendered only when supplied (checklist: license and service prices).
- `content-i18n`: the MoySklad `includes` list repeats `10 users` and `5 retail points`, which are also `limits`. Drop those two lines from `includes` in the real-data seeder, otherwise the card says them twice.

### 5.8 Features by group (`#features`)
- Only rows with value `yes`, `partial`, `addon`. **`no` and unknown are not listed here:** this page says what the product does; the compare page is where gaps are shown honestly with "—" and "No". Groups with nothing to show are hidden.
- Each group: native `<details>` card, summary `min-h-12` h3 + count `6`, chevron rotates under `motion-safe`. First group `open`. Grid 1 → 2 columns at lg, `items-start`.
- Row: `x-feature-value` mark, feature name, `note` under it (`text-[0.88rem] text-muted`), feature `description` likewise if it exists.
- MoySklad today: draft question 18 says no rows are confirmed, so this section stays hidden and the description carries the modules. That is correct behaviour, not a bug.

### 5.9 Where it fits, materials, vendor, implementation
**`#fit`.** Three blocks, `h3` each; 3 columns at lg, 1 at phone; empty block omitted, remaining ones share the width.
- Industries: link chips `min-h-12` → `/solutions?industry={slug}`.
- Integrations: grouped by `type` (`enums.integration_type`), name, logo if present, `note` in muted. Logos on `bg-plate`.
- Hardware: name + `note`, then text link "Equipment setup and integration" → `/auto-id`. RSG SOFT does not sell equipment (owner 2026-11-30): the link offers service and integration only.

**`#implementation`.** Step list from `home.md` §4.6 as a reusable partial: Audit → Proposal → Pilot → Installation → Support, `<ol>`, titles only. No durations or prices unless the owner supplies them. Not for `referral`: whether RSG implements those is unknown (owner question 2).

**`#materials`.** Ghost link cards.
- Brochure: `<a href download>`, icon, "Download brochure", `PDF · 2.4 MB` mono (real size from the disk).
- Video: `<a target="_blank" rel="noopener">` "Watch the video ↗", sr "(opens in a new tab)". No embed: third-party iframes cost LCP and privacy, and `direction.md` forbids autoplay anyway.

**`#vendor`.** `x-vendor-card` wide variant: logo, name, partner badge, country and market, 2-line description clamp, link "About the vendor" → vendor page, plus `website_url` as external link.

**Final CTA (`.panel-dark`).** h2 `product.final_title` (§8), or `product.final_ask` for `coming_soon`; the same primary as the hero; ghost second action per §5.3. `data-hide-mobile-cta`. Focus ring as on the home hero.

### 5.10 Jump nav
`<nav aria-label="On this page">` of anchor links. `min-h-12`, `text-[0.88rem]`, `overflow-x-auto` row. Rendered with 3+ anchors. Not sticky: the header is, and two sticky bars eat too much of a 640px screen. Active-section highlight: not in v1. `html` already has `scroll-padding-top: 72px`.

### 5.11 `/go/{slug}` (part 2)
- `active` + `referral` + `published` + non-empty `referral_url`: count, then 302 to `referral_url`.
- Anything else: 302 to the product page if public, 404 if not.
- Response `X-Robots-Tag: noindex, nofollow`. Disallow `/*/go/` in `robots.txt` (Stage 7).
- Click total increments atomically, per the owner's decision.

### 5.12 Responsive
| Width | Behaviour |
|---|---|
| 360 | One column; order meta, h1, tagline, chips, price, CTAs (stacked, full width), compare, gallery. Sticky bar after hero CTAs leave the screen. |
| 700 | CTAs side by side; gallery full width under text. Header CTA ghost appears. |
| 1000 | Hero two columns. Plans, features, fit at their lg grids. |
| 1160 | Container max, no change. |

---

## 6. Vendors

### 6.1 Partner level (`x-partner-badge`)
`partner_level` is a claim about RSG, so it is shown **as stored, and only where the owner confirmed it**. A vendor without confirmed data stays `is_active = false` (texts-draft rule), so `is_active` is the gate. The column is required; there is no "unknown level" state on public pages.

| Level | Pill | Sentence on the vendor page |
|---|---|---|
| `own_product` | `bg-red-soft text-red-text` | "RSG SOFT's own product." |
| `certified_partner` | `bg-ok-soft text-ok-text` + check icon | "RSG SOFT is a certified partner of {vendor}." |
| `reseller` | `border border-line text-muted` | "RSG SOFT resells {vendor} software." |
| `referral` | **No pill** | No sentence |

- Text from `PartnerLevel::label()`, always text + colour.
- Referral gets no badge because it is not a partner status worth a trust signal, and "partner" could overstate it. Owner question 3.
- Never invent wording like "official" or "authorized", and no tier levels. A partner-certificate image can go next to the sentence when the owner supplies one; there is no field yet, so it is not built.

### 6.2 Vendor card (`x-vendor-card`)
Used on the list (compact) and the product page (wide).

Whole card links via a stretched `h3 > a` (same pattern as §3.2), using `x-card` with hover `border-red`.

| Field | Rule |
|---|---|
| Logo | `bg-plate` tile 120×48 CSS, `object-contain`, `alt="{name}"`, `-360` variant. Colour always (not the greyscale of the home partner strip: here the logo is the content). No logo: name only, no monogram. |
| Name | `h3` |
| Badge | §6.1 |
| Meta | Mono: country (localised with PHP's `\Locale::getDisplayRegion('-UZ', $locale)`; `intl` is on locally, check hosting, fall back to the ISO code; null: omit) · market label |
| Count | `trans_choice`: "3 solutions". Not on the wide variant. |

States: default, hover, focus (overlay outline), no logo, logo load failure (hide `<img>`, name remains). Empty, disabled, loading: n/a.

### 6.3 Vendor list `/{locale}/vendors`
| # | Block | Band |
|---|---|---|
| 1 | Breadcrumbs | bg |
| 2 | Header: eyebrow `// Partners`, h1 "Vendors", lead | bg |
| 3 | Grid of vendor cards | bg |
| 4 | "Can't choose?" band (`catalog_help`) | surface |

- Source: `is_active` vendors with 1+ published product, `sort_order`, then name. Eager count, no N+1.
- Flat list, no filters, no pagination in v1 (12 or fewer expected). If it passes 24, paginate as in §4.8.
- Grid: 1 → 2 (md) → 3 (lg).
- Entry points: vendor card on product pages, and the footer link "Partners" from `home.md` §4.13, added when at least one vendor is live.
- Empty: `x-empty-state`, consultation CTA.

### 6.4 Vendor page `/{locale}/vendors/{slug}`
| # | Block | Band | Notes |
|---|---|---|---|
| 1 | Breadcrumbs: Home / Vendors / Name | surface | |
| 2 | Hero | surface | Logo tile, h1, badge + sentence (§6.1), country · market, description via `.rich`, website link ↗ (`rel="noopener"`), primary **Get a consultation** (`vendor_page`) |
| 3 | Products grid | bg | h2 "{Vendor} solutions" with count. `x-product-card` with compare, 3 columns, §3.6. Paginate above 12 |
| 4 | Final line: link back to all solutions | bg | Text link |

- Inactive or unknown vendor: 404. Active with 0 published products: page renders with `x-empty-state` "No solutions published yet" + consultation; it stays out of the list and the sitemap.
- Long description: full text; no "read more".
- Tray at md+ and phone rules as on the list (§7.6).
- Page uses only `Product::published()`.

Responsive: 360, hero stacks with logo above h1; 700, logo left of the name; 1000+, description `max-w-[68ch]`, no second column.

---

## 7. Compare page `/{locale}/compare?p=a,b,c`

**Goal:** make a decision between up to 3 products, honest about what is unknown.

### 7.1 Rules for `p`
- The URL is the source of truth for what is shown, so a compare link can be shared.
- Parse: split on commas, unique, first 3, resolve through `Product::published()`. `draft`, `archived`, and unknown slugs are dropped.
- Dropped slugs: `x-status-message` above the table: "1 product is no longer available", and JS removes them from localStorage. `data-compare-missing="slug1"` on the table carries them; nothing else about them is exposed.
- No `p`: server renders the empty state. JS reads localStorage and, when it holds items, does `location.replace` to `?p=…`. No-JS: empty state stays.
- Opening a shared link does not overwrite the visitor's stored list. Removing a column does update it.

### 7.2 Blocks, in order
| # | Block | Band |
|---|---|---|
| 1 | Breadcrumbs: Home / Solutions / Compare | bg |
| 2 | Header: h1 "Compare solutions", count mono "2 / 3" | bg |
| 3 | Controls: "Add a product" link to the list (hidden at 3), "Clear" | bg |
| 4 | Legend | bg |
| 5 | Table | surface card |
| 6 | Help band: primary **Get a consultation** (`compare_help`) | surface |

### 7.3 Values (`x-feature-value`)
Mark + word every time. Inline SVG, not Unicode, so glyphs do not vary by font.

| Value | Mark | Text | Colour |
|---|---|---|---|
| `yes` | ✓ check | Yes | `text-ok-text` |
| `partial` | half circle | Partial | `text-ink` |
| `addon` | plus | Paid add-on | `text-ink` |
| `no` | ✕ | No | `text-muted` |
| unknown | **`—` only, no icon** | sr-only "Not specified" | `text-muted`, `font-mono` |

**"—" must never read as "no":**
- `no` always has the ✕ and the word; unknown never has either. They differ in shape and text, not only tone.
- Legend above the table: `— Not specified: ask us`, always shown, in the same order as the table.
- `aria-hidden` on the dash, sr-only "Not specified", because a screen reader skips or mangles a bare dash.
- Never use red for `no`: it would make a partner's product look like a failure, and red is reserved for signals.
- No muted row or strike-through for unknown. No row is shortened to hide it. Tests assert a missing pivot gives "—" and not "No".

`note` from `FeatureCell::note()` under the value, `text-[0.82rem] text-muted`.

### 7.4 Table
Real `<table>`, `<caption class="sr-only">`.

- `thead`: `<th scope="col">` per product: name link, remove button `size-12` × with `aria-label="Remove {name} from compare"`. Sticky, `top-[65px]` (the header height), `bg-surface`, `border-b`.
- First `tbody`, **Overview** (`<th scope="rowgroup">`, then `<th scope="row">`): Vendor, Price, Deployment, Platforms, Business size, Languages, Integrations, Hardware.
- Then one `tbody` per feature group, `sort_order`, group label styled as eyebrow.
- `tfoot`: action per column.

Row rules:
- Feature rows use `FeatureComparison::matrix()`. Eager load all; query count is constant.
- **A feature row where every shown product is unknown is hidden.** A group with no rows is hidden. No feature data at all: only Overview, then a muted line "Feature data is still being added. Ask us for details."
- Overview cells: array values comma-joined in mono; empty: unknown "—". Price cell: `->text()`; `hidden` on `active`: link "Request a price"; `coming_soon`: pill, not "—".
- Integrations: names comma-joined. Hardware: names comma-joined.

Column actions (`tfoot`), all ghost so the view keeps one primary:
| Product | Action |
|---|---|
| Licence or revenue share | Request a demo (`demo`, `compare_column`) |
| Referral | Try ↗ (`/go/{slug}`, `rel="sponsored nofollow noopener"`) |
| `coming_soon` | Ask about this product |

The name link in `thead` covers Details.

**Removing:** the × is a link to the same URL minus that slug; JS also updates localStorage. Works with no JS. Last product removed: empty state.

Colour: in dark theme the card is `bg-surface`; rows divided by `border-line`; no zebra.

### 7.5 Layouts
**md and up:** normal table, `table-fixed`, first column 28%, products share the rest. 1 product: table `max-w-[640px]`.

**Below 700: no horizontal scroll.** At 360 with 3 products a sideways-scrolling table hides columns and loses the row label. Instead each row becomes a label line + value columns (checked in the mockup):
- CSS: `thead, tbody, tfoot { display:block }`, `tr { display:grid; grid-template-columns:repeat(var(--n), minmax(0,1fr)) }`, `tbody th[scope=row], th[scope=rowgroup] { grid-column:1/-1 }`. `--n` is set inline to the product count.
- `display` changes strip table semantics in browsers, so **add ARIA roles explicitly**: `role="table"`, `rowgroup`, `row`, `columnheader`, `rowheader`, `cell`.
- Product columns are 109px wide at 3 products: names `text-[0.82rem]`, `overflow-wrap:anywhere`, line-clamp 3 with the full name in the link's accessible name. The × stacks under the name. `thead` stays sticky.
- Values `text-[0.82rem]`, wrap; "Paid add-on" takes 2 lines in ru, tested.
- `tfoot` actions on phone: stack one per row, full width, prefixed with the product name, because a 109px button can't hold the label. Below them the help band.

| Width | Behaviour |
|---|---|
| 360 | Stacked rows; 1, 2 or 3 columns. Global sticky CTA stays, hidden when help band is on screen |
| 700 | Table, first column 28% |
| 1000 | Same, more air |
| 1160 | Container max |

### 7.6 Compare toggle and tray (localStorage), built in part 1
**Store.** Key `rsg.compare.v1`, JSON array of `{slug, name}` in add order, max 3. Product names are not translated, so names are safe across locales.
- Read and write in try/catch. Storage blocked: keep state in memory for the page; the tray still works until reload.
- `storage` event syncs other tabs. `pageshow` re-syncs after back navigation (bfcache). Checkbox has `autocomplete="off"` so browsers do not restore a stale tick.
- Never store anything except slug and public name.

**Toggle (`x-compare-toggle`).** `<label class="relative z-10 inline-flex min-h-12 items-center gap-2 text-[0.88rem]">` + checkbox + "Compare" + sr-only product name, so 2.5.3 Label in Name holds. Props: `slug`, `name`. Sets `data-in-compare` on the closest card.

**Limit.** Ticking a 4th: revert the tick, tray message "You can compare up to 3 products. Remove one first." The control stays enabled.

**Without JS:** toggle and tray are hidden by `html:not(.js) [data-compare-ui] { display:none }`, so no CLS and no dead controls.

**Tray (`x-compare-tray`).** `<aside aria-label="Compare list">`, `hidden` until the store has 1+ item. On list, category, vendor and product pages; never on home or compare.
A persistent `<p role="status">` inside carries messages. Focus is never moved.

| Items | Content |
|---|---|
| 1 | "1 / 3", hint "Add one more to compare", Clear, button Compare (ghost, works, goes to a 1-product page) |
| 2–3 | "2 / 3", Clear, button Compare (ghost) |

The tray button is **ghost**: Compare is the warm action (`direction.md` §7) and the view already has its red consultation button.

| Width | Behaviour |
|---|---|
| Below 700, list, category, vendor | Fixed bottom, **replaces** the sticky consultation bar while it has items (set `data-mobile-cta` hidden). Same 76px height so nothing jumps. Row: count, Clear, Compare. To remove one item, untick its card |
| Below 700, product page | No tray: the product sticky bar stays. Hero shows a text link "Compare (2)" |
| 700+ | Fixed bottom bar, `bg-surface border-t`, container width: product names (each with × `size-12`, truncate at 200px), count, Clear, Compare. JS sets `html.has-tray` → `body { padding-bottom: 76px }`, and the Apply button's `sticky bottom-[76px]` |

Z-index: `z-20`, same as the header. Sheets and lightbox are in the top layer.
Motion: `translateY(100%) → 0` over 200ms under `no-preference`; reduced: appears at once.
Tray states: hidden, 1, 2, 3, limit message, focus on each control.

### 7.7 Empty state
`x-empty-state`: "Nothing to compare yet", "Tick Compare on up to 3 solutions, then come back here." Primary **Browse solutions** (`solutions.index`), ghost **Get a consultation** (`compare_help`).

---

## 8. Copy (`lang/{uz,ru,en}/catalog.php`, new file)

Proposals for `content-i18n`. All uz needs a native check and must use `ʻ`/`ʼ` (`direction.md` §5). Labels for deployment, platform, size, market, status, partner level, integration type and feature values already exist in `lang/*/enums.php`. Prices in `price.php`. `ui.cta.consultation` and `ui.cta.request_demo` exist.

| Key | en | ru | uz |
|---|---|---|---|
| `list.eyebrow` | Catalog | Каталог | Katalog |
| `list.title` | Solutions | Решения | Yechimlar |
| `list.lead` | Business software from POS to ERP: compare, ask for a price, and we set it up. | ПО для бизнеса от кассы до ERP: сравните, запросите цену, а мы внедрим. | POSʼdan ERPʼgacha biznes dasturlari: solishtiring, narxini soʻrang, biz joriy qilamiz. |
| `list.all` | All | Все | Barchasi |
| `results.count` | :count solution\|:count solutions | :count решение\|:count решения\|:count решений | :count ta yechim |
| `filter.title` | Filters | Фильтры | Filtrlar |
| `filter.industry` | Industry | Отрасль | Soha |
| `filter.size` | Business size | Размер бизнеса | Biznes hajmi |
| `filter.deployment` | Deployment | Развёртывание | Joylashtirish |
| `filter.platform` | Platform | Платформа | Platforma |
| `filter.vendor` | Vendor | Вендор | Ishlab chiqaruvchi |
| `filter.market` | Local or global | Местное или зарубежное | Mahalliy yoki xorijiy |
| `filter.priced` | With a published price | С указанной ценой | Narxi koʻrsatilganlar |
| `filter.apply` | Apply | Применить | Qoʻllash |
| `filter.show` | Show results | Показать результаты | Natijalarni koʻrsatish |
| `filter.reset` | Reset filters | Сбросить фильтры | Filtrlarni tozalash |
| `filter.reset_short` | Reset | Сбросить | Tozalash |
| `filter.close` | Close filters | Закрыть фильтры | Filtrlarni yopish |
| `filter.remove` | Remove filter: :name | Убрать фильтр: :name | Filtrni olib tashlash: :name |
| `sort.label` | Sort | Сортировка | Saralash |
| `sort.featured` | Featured | Рекомендуемые | Tavsiya etilgan |
| `sort.name` | Name | По названию | Nomi boʻyicha |
| `sort.price` | Price | По цене | Narxi boʻyicha |
| `empty.filters_title` | Nothing matches these filters | По этим фильтрам ничего нет | Bu filtrlar boʻyicha hech narsa topilmadi |
| `empty.filters_text` | Remove a filter, or tell us what you need and we will find it. | Уберите фильтр или расскажите, что нужно, и мы подберём. | Filtrni olib tashlang yoki nima kerakligini ayting, biz topib beramiz. |
| `empty.category_title` | We are still adding solutions here | Здесь пока добавляем решения | Bu yerga yechimlar qoʻshilmoqda |
| `cta.find` | Ask us to find software | Попросить подобрать ПО | Dastur tanlashni soʻrash |
| `help.title` | Can't choose? | Не можете выбрать? | Tanlay olmayapsizmi? |
| `help.text` | Tell us about your business and we will suggest what fits. | Расскажите о своём бизнесе, и мы подскажем, что подойдёт. | Biznesingiz haqida ayting, sizga mosini tavsiya qilamiz. |
| `card.details` | Details | Подробнее | Batafsil |
| `card.compare` | Compare | Сравнить | Solishtirish |
| `card.try` | Try | Попробовать | Sinab koʻrish |
| `card.ask` | Ask | Спросить | Soʻrash |
| `card.more` | :count more | ещё :count | yana :count |
| `a11y.new_tab` | (opens in a new tab) | (откроется в новой вкладке) | (yangi oynada ochiladi) |
| `cta.request_price` | Request a price | Запросить цену | Narx soʻrash |
| `cta.price_short` | Price | Цена | Narx |
| `cta.ask_product` | Ask about this product | Спросить о продукте | Mahsulot haqida soʻrash |
| `cta.try_register` | Try / Register | Попробовать / Регистрация | Sinab koʻrish / Roʻyxatdan oʻtish |
| `cta.request_plan` | Request this plan | Запросить этот тариф | Ushbu tarifni soʻrash |
| `product.vendor_site_note` | Registration happens on the vendor's site. | Регистрация проходит на сайте вендора. | Roʻyxatdan oʻtish ishlab chiqaruvchi saytida amalga oshiriladi. |
| `product.price` | Price | Цена | Narx |
| `product.on_page` | On this page | На этой странице | Shu sahifada |
| `product.overview` | Overview | Обзор | Umumiy maʼlumot |
| `product.plans` | Plans and prices | Тарифы и цены | Tariflar va narxlar |
| `product.recommended` | Recommended | Рекомендуем | Tavsiya etamiz |
| `product.features` | Features | Возможности | Imkoniyatlar |
| `product.fit` | Where it fits | Где подойдёт | Qayerga mos keladi |
| `product.industries` | Industries | Отрасли | Sohalar |
| `product.integrations` | Integrations | Интеграции | Integratsiyalar |
| `product.hardware` | Compatible hardware | Совместимое оборудование | Mos uskunalar |
| `product.hardware_service` | Equipment setup and integration | Настройка и интеграция оборудования | Uskunani sozlash va integratsiya |
| `product.implementation` | How we implement | Как мы внедряем | Qanday joriy qilamiz |
| `product.materials` | Materials | Материалы | Materiallar |
| `product.brochure` | Download brochure | Скачать брошюру | Broshyurani yuklab olish |
| `product.video` | Watch the video | Смотреть видео | Videoni koʻrish |
| `product.about_vendor` | About the vendor | О вендоре | Ishlab chiqaruvchi haqida |
| `product.final_title` | Next step: see it working | Следующий шаг: посмотреть в работе | Keyingi qadam: ishda koʻring |
| `product.final_ask` | Have a question about this product? | Есть вопрос об этом продукте? | Bu mahsulot haqida savolingiz bormi? |
| `vendor.eyebrow` | Partners | Партнёры | Hamkorlar |
| `vendor.title` | Vendors | Вендоры | Ishlab chiqaruvchilar |
| `vendor.lead` | Whose software we sell and implement. | Чьё ПО мы продаём и внедряем. | Kimning dasturlarini sotamiz va joriy qilamiz. |
| `vendor.solutions` | :vendor solutions | Решения :vendor | :vendor yechimlari |
| `vendor.none` | No solutions published yet | Решения пока не опубликованы | Yechimlar hali eʼlon qilinmagan |
| `vendor.level.own_product` | RSG SOFT's own product. | Собственный продукт RSG SOFT. | RSG SOFTning oʻz mahsuloti. |
| `vendor.level.certified_partner` | RSG SOFT is a certified partner of :vendor. | RSG SOFT — сертифицированный партнёр :vendor. | RSG SOFT — :vendor sertifikatlangan hamkori. |
| `vendor.level.reseller` | RSG SOFT resells :vendor software. | RSG SOFT продаёт ПО :vendor. | RSG SOFT :vendor dasturlarini sotadi. |
| `compare.title` | Compare solutions | Сравнение решений | Yechimlarni solishtirish |
| `compare.add` | Add a product | Добавить продукт | Mahsulot qoʻshish |
| `compare.clear` | Clear | Очистить | Tozalash |
| `compare.remove` | Remove :name from compare | Убрать :name из сравнения | :name ni solishtirishdan olib tashlash |
| `compare.overview` | Overview | Обзор | Umumiy maʼlumot |
| `compare.unknown` | Not specified | Не указано | Koʻrsatilmagan |
| `compare.legend_unknown` | Not specified: ask us | Не указано: спросите нас | Koʻrsatilmagan: bizdan soʻrang |
| `compare.no_features` | Feature data is still being added. Ask us for details. | Данные о возможностях ещё добавляются. Спросите нас. | Imkoniyatlar haqidagi maʼlumotlar qoʻshilmoqda. Bizdan soʻrang. |
| `compare.missing` | :count product is no longer available\|:count products are no longer available | :count продукт недоступен\|:count продукта недоступны\|:count продуктов недоступны | :count ta mahsulot endi mavjud emas |
| `compare.empty_title` | Nothing to compare yet | Пока нечего сравнивать | Hozircha solishtiradigan narsa yoʻq |
| `compare.empty_text` | Tick Compare on up to 3 solutions, then come back here. | Отметьте «Сравнить» у трёх решений и вернитесь сюда. | 3 tagacha yechimda «Solishtirish»ni belgilang va shu yerga qayting. |
| `compare.browse` | Browse solutions | Смотреть решения | Yechimlarni koʻrish |
| `compare.limit` | You can compare up to 3 products. Remove one first. | Можно сравнить до 3 продуктов. Сначала уберите один. | 3 tagacha mahsulotni solishtirish mumkin. Avval bittasini olib tashlang. |
| `compare.one_more` | Add one more to compare | Добавьте ещё один для сравнения | Solishtirish uchun yana bittasini qoʻshing |
| `compare.list` | Compare list | Список сравнения | Solishtirish roʻyxati |
| `pagination.nav` | Pagination | Страницы | Sahifalar |
| `pagination.prev` | Previous page | Предыдущая страница | Oldingi sahifa |
| `pagination.next` | Next page | Следующая страница | Keyingi sahifa |

New in `ui.php`: `cta.consultation_short`: Consultation / Консультация / Konsultatsiya.

Known: the uz gap around `ʻ` in Plex Mono and Sans is the font-subset issue already on the roadmap (`direction.md` §10); the mockup shows it. Price and enum strings in uz still need the roadmap's native check (`1 200 000 so'm / oy dan`).

---

## 9. Acceptance criteria

### 9.0 All parts
- [ ] Renders at 360 / 700 / 1000 / 1160 in uz, ru, en with no horizontal page scroll.
- [ ] Light and dark system themes: text ≥ 4.5:1, control boundaries and focus ≥ 3:1, including hover and active.
- [ ] Every interactive target ≥ 48×48, keyboard reachable, visible focus.
- [ ] `prefers-reduced-motion: reduce`: no transform or transition runs anywhere in the catalog.
- [ ] No view shows two red CTAs, phone sticky bars included (the global desktop header CTA is the accepted exception from `home.md`); the header CTA is ghost on the product page. Active chips and page numbers do not count.
- [ ] Public HTML, on every catalog route, contains no `referral_url` value, no `revenue_share_percent`, no `commercial_notes` text, no sales-model label (feature test).
- [ ] Draft and archived products never appear on any route; catalog reads go through `CatalogCache`.
- [ ] Query count does not grow with the number of products on list, vendor, product and compare pages.
- [ ] Each page has breadcrumbs, a single h1, and a heading order with no skips.
- [ ] Every public route and filter has a feature test. Mobile Lighthouse ≥ 90 for performance, accessibility and SEO on list and product pages. CLS < 0.05.
- [ ] Language switcher keeps filters and the `contact` query (§2.8); `hreflang` links stay clean.
- [ ] No `[PLACEHOLDER]` reaches a production view.

### 9.1 Part 1: list, category, card, thumbnails, tray
Card
- [ ] Only `x-product-card` renders software, and it has no `bg-red-fill` element.
- [ ] Variants match §3.4 for: licence, revenue share (identical HTML to licence), referral, hidden price, `coming_soon`.
- [ ] `coming_soon` card has the pill, no price text, no Try, and an Ask link with `source=card_ask`.
- [ ] Referral card link is `/{locale}/go/{slug}` with `rel` containing `sponsored` and `nofollow`, `target="_blank"`, and sr "opens in a new tab".
- [ ] One Tab stop for the card link; "Details" is `aria-hidden`; a click anywhere except Try, the price link and Compare opens the product.
- [ ] Focus outline is fully visible around the card.
- [ ] Product without image, without logo: stage keeps 16:9, monogram shows, row heights align. Broken image shows the same fallback.
- [ ] Each `PriceTag` variant in §3.3 renders; a number never breaks across lines.
- [ ] Empty `platforms` or `ui_languages` leave no chip and no "—".
- [ ] Long name (80 characters, ru and uz) wraps without overflow at 277 and 328.

List
- [ ] Each filter narrows results alone and combined: OR inside a group, AND between groups. Feature test per param, scalar and array.
- [ ] Unknown values are ignored without error and show no chip.
- [ ] `?category=pos` redirects 301 to `/solutions/pos`.
- [ ] A group with fewer than 2 options is not rendered; with no groups, no panel and no Filters button.
- [ ] Sort by price: UZS asc, USD asc, on request, hidden, `coming_soon`, per §4.6 (test with mixed currencies). Unpriced never comes first.
- [ ] Count equals the paginator total. Plural forms correct in ru.
- [ ] Each chip removes only its value. "Reset filters" returns the bare URL.
- [ ] Apply, sort, chip and pagination URLs end at `#results` and keep the other params; page resets to 1.
- [ ] Pagination: 12 per page, `aria-current`, past-the-end redirect, not rendered for one page.
- [ ] Empty states per §4.9, with both actions in the filter case; "Can't choose?" band absent then.
- [ ] Filtered URL has `noindex,follow` and canonical to the base page.

Sheet
- [ ] Opens with Filters; focus moves into it; Tab stays inside; Escape, ×, and backdrop tap close it; focus returns to Filters.
- [ ] Closing without applying leaves URL and ticks as they were.
- [ ] Only one `#filter-form` in the DOM at any time.
- [ ] Widening to ≥ 1000 while open closes it, and the panel works.
- [ ] Reduced motion: appears without slide.
- [ ] JS off: panel reachable through the Filters link; form submit, sort, chips and pagination all work; compare UI not shown.

Category
- [ ] Inactive category 404. Intro from `description`; no description, no gap.
- [ ] Rail: current chip `aria-current="page"`; empty categories absent; other filters kept.

Thumbnails
- [ ] Upload writes all 4 variants, no crop, no upscale, transparency kept (test with a 458px PNG and a transparent PNG).
- [ ] Removing an image removes its variants. GD failure keeps the original and the save.
- [ ] Backfill command works on existing files. First 3 cards are not lazy; first has `fetchpriority="high"`.

Compare store
- [ ] Tick persists across reload, pages and tabs. 4th tick reverts and shows the limit message in a status region.
- [ ] Blocked localStorage throws no error.
- [ ] Phone: tray replaces the sticky bar with no jump; at 700+ page content is not covered by it.

### 9.2 Part 2: product page, `/go`
- [ ] Section order per §5.1; a section with no data leaves no heading, gap or jump link, and bands still alternate.
- [ ] MoySklad reference data (one plan, no features, video or brochure, no logo) renders a complete-looking page.
- [ ] CTA matrix §5.3 for licence, revenue share, referral, `coming_soon`; each link has the right `type`, `source`, `product`.
- [ ] Primary CTA fully visible at 360×640 with the longest uz strings.
- [ ] Referral: lead button is red, Try is ghost, note shown; Try uses `/go`, `rel` has `sponsored nofollow`.
- [ ] `coming_soon`: no price anywhere (edition prices included), no Request a price, no Try, no sticky Price. Test asserts the amount string is absent.
- [ ] Phone sticky bar is hidden while hero CTAs or the final band are on screen, and shows otherwise.
- [ ] Plan cards: limits omit nulls; recommended is the only primary among plans; a single plan uses the wide layout; `edition` in the link.
- [ ] Features list shows `yes/partial/addon` only; nothing for no or unknown; empty group hidden.
- [ ] Description renders Markdown lists; raw HTML and `javascript:` links are stripped (test).
- [ ] Gallery: works by keyboard; Escape closes; focus returns; arrows move; works as links with JS off; every image has alt in the locale or a fallback.
- [ ] Brochure shows real type and size. Video opens in a new tab; no iframe on the page.
- [ ] `/go/{slug}`: referral counts and redirects; other products, `coming_soon` and non-public cases per §5.11; `noindex` header.
- [ ] Vendor card shows the badge per §6.1.

### 9.3 Part 3: vendors
- [ ] List: only active vendors with 1+ published product; order by `sort_order`; count correct; no N+1.
- [ ] Partner level shown per §6.1; referral has no pill and no sentence; no other partner wording in code or lang.
- [ ] Logos on `bg-plate`, legible in dark theme. No logo: name alone. Load failure: name remains.
- [ ] Vendor page: inactive 404; only `published()` products; empty state with 0 products; compare and tray work; `vendor` in the lead link.
- [ ] Website link has `rel="noopener"`, opens in a new tab with sr text.

### 9.4 Part 4: compare
- [ ] 1, 2 and 3 products render; a 4th slug is ignored; duplicates dropped.
- [ ] `draft`, `archived` and unknown slugs dropped, a status message shown, localStorage pruned, nothing about them exposed.
- [ ] Missing pivot shows "—" with sr "Not specified"; `no` shows ✕ + word. Test asserts a product without a row does not output the "No" label.
- [ ] Legend always shown. Row with all unknown hidden; a row with one unknown stays.
- [ ] No feature data: Overview + the muted line; no empty table.
- [ ] Price cell: `coming_soon` has pill and no price; `hidden` has link, not "—".
- [ ] 360 with 3 products: no horizontal scroll; every row label visible; sticky product names; screen reader reads row and column headers (explicit roles).
- [ ] Remove works with JS off and updates localStorage with JS on. Last removed → empty state.
- [ ] Empty `/compare` with stored items goes to `?p=…`; with none or no JS shows the empty state.
- [ ] Column actions are ghost; only one primary on the page.
- [ ] `noindex,follow`, canonical `/compare`.

---

## 10. MoySklad checklist coverage in Stage 4

| Checklist area | Covered here | Still open |
|---|---|---|
| Human URLs, breadcrumbs, canonical, images, CWV | §2.1, §2.6, §2.8, x-breadcrumbs | `robots.txt`, sitemap: Stage 7 |
| Nav, CTAs, accessibility, 404 for gone products | Whole spec | **Site search**: outside Stage 4; question 7 |
| Module description (sales, purchasing, warehouse, finance, CRM) | §5.6 from approved draft | **Production** not claimed: source text does not state it, though the screenshots show the menu. Owner to confirm |
| Implementation stages | §5.9 | Durations from owner |
| Licence prices + service prices | §5.7, line for service price | Prices and service prices: owner |
| Industry pages "MoySklad for retail/wholesale/production/marketplaces" | Filter URLs only | **Not met**: needs real pages; question 6 |
| Cold / warm / hot paths | Help band, compare, demo | Lead magnet (guide): owner. Online chat: not planned. Analytics goals: `source` is ready for them |
| Consent checkbox, CRM integration | Stage 5 | |
| Cases, reviews, logos, certificates | Not invented, not built here | Owner data. Certificate slot on vendor page: question 3 |

## 11. Notes for `laravel-backend`
- Migration for the referral click total (owner decision). No other schema change: thumbnails need none.
- `U+00A0` in `PriceTag::formattedAmount()` (§3.3).
- `Product::published()` plus sort expression per §4.6.
- `LocaleUrls` split (§2.8). `LeadLink` helper (§2.2).
- `Product`'s `#[Hidden]` should also cover `referral_url` and `sales_model` (roadmap open question): this spec assumes yes.
- Tests: public pages never contain notes or share; `coming_soon` never shows edition prices.
- `SaveVendor` and `SaveProductMedia` call the thumbnail service.

---

## 12. Files, decisions, open questions

**Files written**
- `.claude/docs/design/specs/catalog.md`
- `.claude/docs/design/mockups/catalog.html`

**Key decisions**
- No red on cards. Red means "talk to RSG" and never leaves the site; Try and external links are ghost with an arrow.
- Category is navigation (a rail of links with real URLs), the other 7 filters are one GET form with an explicit Apply.
- Filter groups with fewer than 2 options hide themselves, so a one-product catalog looks intentional.
- Sort by price: UZS, then USD, then on request, hidden, coming soon. No currency conversion, no period normalising.
- The sheet is a native `<dialog>`, the same form node moves into it. No library, no duplicated inputs.
- Compare on phones uses label rows plus value columns, not a sideways-scrolling table.
- "—" has no icon and no word; "No" always has ✕ and the word; the legend is always shown.
- Thumbnails fit inside a 16:9 box, never crop, four fixed file names, no schema change.
- One token proposed: `--rsg-plate`.

**Open questions for the owner**
1. **Images:** are the Russian-interface, ruble screenshots acceptable on an Uzbek site? `9.png` (illustration, only the МойСклад logo) is the only neutral one; if not, it should be the main image.
2. **Referral CTA:** on referral products, red = "Get a consultation" and ghost = "Try / Register". Agreed? And does RSG implement referral products? (How-we-implement is hidden for them until it is known.)
3. **Partner badge:** referral vendors show no badge. Agreed? Do you want a disclosure on referral products (a line such as "RSG SOFT may receive a commission")? Any legal need in Uzbekistan? Will you supply partner certificates to show on vendor pages?
4. **USD and UZS** in one catalog: price sort lists UZS first, then USD, with no conversion. Will any product really be in USD?
5. **`no` on product pages:** I hide `no` features on the product page and show them only in compare. OK?
6. **Industry landing pages** for the checklist need real pages and text. Add them as a stage, or after Stage 4?
7. **Site search** is a checklist item and is not in Stage 4. Add a `?q=` box to the list later?
8. **Service prices:** do you want implementation prices on product pages?
