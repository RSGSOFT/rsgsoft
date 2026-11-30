# Services, Auto-ID and Startup page spec

Status: v1, 2026-11-05 (ui-ux-designer). For `frontend-blade`, `content-i18n`, `qa-reviewer`. Stage 6.
Depends on `direction.md`, the `rsg-design-system` skill, `home.md`. English copy below; `content-i18n` writes ru and uz. Design at 360px with the uz string.

## 1. Shared rules

- **Files.** Views `pages/{services,auto-id,startup}.blade.php`. Text `lang/{uz,ru,en}/{services,auto_id,startup}.php`, each with `meta.title`, `meta.description`. Keep route names `services`, `auto-id`, `startup`. Services and Startup stay `Route::view`; Auto-ID gets a small controller passing `HomePage::hardwareTypes()` (exists, cached, ordered by id). No migration, no package.
- **Bands.** bg: `border-t border-line py-13 md:py-18 lg:py-22`. surface: same plus `band-surface bg-surface`. panel: `panel-dark` plus same padding. Hero and final CTA are the only two panels.
- **New component `x-page-hero`** (the only one; three pages would copy the same markup). Lift the left column of the home hero: `panel-dark border-b border-line`, `x-breadcrumbs` (Home / page, from `ui.nav.*`), eyebrow, h1 + accent span (`text-hero-accent`), lead, `data-hide-mobile-cta` CTA group (slot), optional chips (slot). One column, `max-w-[760px]`, `py-8 md:py-14 lg:py-20`. Props: `eyebrow`, `title`, `accent`, `lead`, `crumbs`.
- **Section headers.** `x-section-header`. The `// 01 Label` eyebrow needs `//` hidden from AT and the component escapes its eyebrow: add a backward-compatible `marker` prop that prints `<span aria-hidden="true">//</span>` first.
- **CTAs.** Every lead link is `App\Support\LeadLink::to(LeadType::X, 'source')`. `source` must match `[a-z0-9_]{1,50}`: **underscores only**, a hyphenated source (as written in `home.md`) is silently dropped. Each page passes `:headerCta` with `variant => 'ghost'` (so the hero button is the only red one in view) and `<x-slot:mobileCta>`. Put `data-hide-mobile-cta` on every CTA group and `scroll-mt-20` on every anchored section.
- **Cards.** Static content uses `x-card` (`tag="li"` in a `<ul>`), no hover. `.card-tech` is for whole-card links, so not used here. No per-item icons.
- **States.** Buttons from `x-button` (default, hover, focus). Server-rendered: no loading state. Only `hardwareTypes()` can be empty (§3).
- **Slot (missing owner data).** `@env('local')` renders `<x-card class="border-dashed"><p class="tag">[PLACEHOLDER: …]</p></x-card>`, English literal in Blade, no lang key. Production renders nothing and leaves no gap.
- **Motion.** `x-button` hover under `motion-safe` only. No scroll reveals or animated diagrams, so there is nothing to reduce.
- **Phone (all).** Hero buttons stacked; primary fully visible at 360×640 in uz (lead ≤ 4 lines: shorten the string, not the type). Section CTAs full width below `md`. Grids `gap-3 md:gap-4`.

## 2. `/services`

**Audience:** owners and IT managers who need what ready-made software does not cover, or help putting it to work. Mostly warm or hot.
**Job:** show that RSG builds, connects, implements and supports, then get a consultation request.

| # | Section | Band | Anchor | Content | Reuse |
|---|---|---|---|---|---|
| 1 | Hero | panel | | Copy + 2 CTAs | `x-page-hero` |
| 2 | Custom development | bg | `#development` | 4 title-only tiles, grid 2 → 2 → 4 | `x-card` |
| 3 | Integrations | surface | `#integrations` | 4 title-only tiles, same grid, ghost CTA. Slot: `[PLACEHOLDER: confirmed fiscal and payment systems]` | `x-card` |
| 4 | Implementation | bg | `#implementation` | Steps, primary CTA. Slot: `[PLACEHOLDER: typical duration per step]` | `x-step-list` with `catalog.product.steps`, `catalog.product.steps_label` (no new step copy) |
| 5 | Support | surface | `#support` (home card 04) | Lead, link to `/auto-id#service`, ghost CTA. Slot: `[PLACEHOLDER: support scope: channels, hours, response time, training, data migration]` | section header |
| 6 | Proof | bg | | Slot only: `[PLACEHOLDER: cases, service prices]` (MoySklad checklist). Band absent in production | slot |
| 7 | Final CTA | panel | | Title, lead, 2 CTAs | `x-button` |

The docs give item names only, so tiles have no descriptions, and only 1C is named: no fiscal or payment provider.

| Key (`services.`) | en |
|---|---|
| `hero.eyebrow` | Services |
| `hero.title` / `.accent` | Custom software and integrations, / implemented and supported |
| `hero.lead` | We build web systems, connect them with 1C, POS, fiscal and payment systems, then implement and support them. For businesses in Uzbekistan. |
| `hero.secondary` | How we work |
| `development.eyebrow` / `.title` / `.lead` | 01 Development / Custom development / Systems built for your business when ready-made software is not enough. |
| `development.items.{web,dashboards,ecommerce,pda}` | Laravel web systems / CRM and BI dashboards / E-commerce / PDA apps |
| `integrations.eyebrow` / `.title` / `.lead` | 02 Integrations / Integrations / We connect new software with the systems you already use. |
| `integrations.items.{one_c,pos,fiscal,payment}` | 1C / POS systems / Fiscal systems / Payment systems |
| `integrations.cta` | Discuss an integration |
| `implementation.eyebrow` / `.title` / `.lead` / `.cta` | 03 Implementation / How we implement / Five steps, from audit to support. / Start with an audit |
| `support.eyebrow` / `.title` / `.lead` | 04 Support / Support / Support is the last step of our implementation process. |
| `support.hardware_link` / `.cta` | Hardware setup and repair / Ask about support |
| `final.title` / `.lead` | Tell us about your task / We will suggest the next step. |

**CTAs** (`type`, `source`; label `ui.cta.consultation` unless noted):
- Hero: primary `consultation`, `services_hero`; ghost `hero.secondary` → `#implementation`.
- Integrations: ghost `integrations.cta`, `consultation`, `services_integrations`. Implementation: primary `implementation.cta`, `consultation`, `services_implementation`. Support: ghost `support.cta`, `contact`, `services_support`.
- Final: primary `consultation`, `services_final`; ghost `home.hero.secondary` → `solutions.index`.
- Header `consultation`, `services_header`. Sticky `consultation`, `services_sticky`.

**Phone:** tiles stay 2 columns with wrapping text; `x-step-list` is already vertical.

**Acceptance**
- [ ] Order as above; `#support` resolves from home.
- [ ] Only 1C is named; no provider, duration, SLA, training or price claim.
- [ ] Production HTML has no `[PLACEHOLDER` and no empty proof band.
- [ ] Each lead link opens the form with the listed type and stores the listed source.

## 3. `/auto-id`

**Audience:** hardware buyers and people with a broken device. Often hot, on a phone.
**Job:** show which hardware RSG works with and that it sets up and repairs it, then get a consultation request. No prices.

| # | Section | Band | Anchor | Content | Reuse |
|---|---|---|---|---|---|
| 1 | Hero | panel | | Copy + 2 CTAs | `x-page-hero` |
| 2 | Hardware types | bg | `#hardware` | `$hardwareTypes` as name-only tiles, grid 2 → 3 → 3. Each `<li id="{{ $slug }}">` so `/auto-id#{slug}` (`home.md` §4.7) lands. Not links: the catalog has no hardware filter. **Empty: skip the whole section** | `x-card` |
| 3 | Integrations and drivers (replaced "Packages", owner 2026-11-30: RSG SOFT does not sell equipment) | surface | `#integration` | 2 cards (`connect`, `drivers`): name h3, one line. Slot `[PLACEHOLDER: device types, brands and systems we integrate and write drivers for]`. Grid 1 → 2. Ghost CTA | `x-card` |
| 4 | Setup and repair | bg | `#service` | 2 cards, grid 1 → 2, primary CTA. Slot: `[PLACEHOLDER: brands, warranty, on-site or workshop, service area, response time]` | `x-card` |
| 5 | Final CTA | panel | | Title, lead, 2 CTAs | `x-button` |

Wording rule: the DB list includes ESL, kiosk and RFID reader, which CLAUDE.md does not list as hardware RSG supplies. Say "Equipment we service and integrate", never "we sell", "supply", "pick hardware", "in stock" or "available". Owner 2026-11-30: RSG SOFT does not sell equipment; the hero says so. Name no brands or systems until the owner confirms them.

| Key (`auto_id.`) | en |
|---|---|
| `hero.eyebrow` | Auto-ID |
| `hero.title` / `.accent` | Barcode and POS equipment, / serviced and integrated |
| `hero.lead` | We set up and repair barcode scanners, label and receipt printers, PDA terminals, POS terminals and scales, connect them to your software and write drivers for them. We do not sell equipment. |
| `hero.secondary` | Integrations and drivers |
| `hardware.eyebrow` / `.title` | 01 Equipment / Equipment we service and integrate |
| `integration.eyebrow` / `.title` / `.lead` / `.cta` | 02 Integration / Integrations and drivers / We make the equipment work with the software you already use. / Discuss an integration |
| `integration.items.{connect,drivers}.name` | Integration / Drivers |
| `integration.items.{…}.text` | We connect barcode and POS equipment to accounting, POS and warehouse software. / We write drivers and connector software for devices your system does not support. |
| `service.eyebrow` / `.title` / `.cta` | 03 Service / Setup and repair / Request service |
| `service.setup.title` / `.text` | Setup / Setup of barcode and POS hardware. |
| `service.repair.title` / `.text` | Repair / Repair of barcode and POS hardware. |
| `final.title` / `.lead` | Need a repair or an integration? / Tell us what you have and what you need. |

**CTAs**, all type `consultation` (this overrides `price` in `direction.md` §7 for this page; label `ui.cta.consultation` unless noted):
- Hero: primary `auto_id_hero`; ghost `hero.secondary` → `#integration`.
- Integration: ghost `integration.cta`, `auto_id_integration`. Service: primary `service.cta`, `auto_id_service`.
- Final: primary `auto_id_final`; ghost `home.hero.secondary` → `solutions.index`.
- Header `auto_id_header`. Sticky `auto_id_sticky`.

**Phone:** the uz PDA string ("Ma'lumot yig'ish terminali (PDA)") must wrap, not overflow (`min-w-0`, `break-words`).

**Acceptance**
- [ ] Tiles come from the DB in the current locale, with `id="{slug}"`.
- [ ] With 0 types the page renders with no empty heading.
- [ ] No price, currency, brand or quantity on the page.
- [ ] Every lead CTA has type `consultation`; production HTML has no `[PLACEHOLDER`.

## 4. `/startup`

**Audience:** retail owners who could pilot, partners, curious visitors.
**Job:** show the ecosystem honestly as a plan and recruit pilot partners. It must not read as products on sale.

| # | Section | Band | Anchor | Content | Reuse |
|---|---|---|---|---|---|
| 1 | Hero | panel | | Vision line, 2 CTAs, chips linking to `#layer-{key}` (`min-h-12`) | `x-page-hero` |
| 2 | Vision | bg | `#vision` | 3 cards, grid 1 → 3 | `x-card` |
| 3 | Layers and projects | surface | `#projects` | One `<section id="layer-{key}">` per layer: mono number + h3, then a `<ul>` of project cards: h4 name, badge row (omitted when empty), one line. `lg`: `grid-cols-[220px_1fr]`; cards `md:grid-cols-2 lg:grid-cols-3`. Names are not links | `x-card`, `x-status-pill` |
| 4 | Roadmap | bg | `#roadmap` (home) | `<ol>` of 3 cards, grid 1 → 3: `tag` phase name, `<ul>` of items | `x-card` |
| 5 | Pilot | panel | `#pilot` (home) | Title, lead, 1 CTA. Slot: `[PLACEHOLDER: pilot partner terms: who qualifies, what the partner gets]` | `x-button` |

**Data: static, no tables.** Structure in `config/startup.php`, text in `lang/*/startup.php`. The home teaser (`home.md` §4.9) reads the same config.
```php
'layers' => [
    'core' => ['hub' => ['name' => 'RSG Hub', 'status' => null, 'claude' => false], 'connect' => [/* same */]],
    'devices' => [/* pos, scale, shelf, selfcheck, kiosk */],
    'mobile_online' => [/* mobile, shop */],
    'intelligence' => [/* insight, docs_ai, guard */],
],
```

**Status pill.** Every `status` ships as `null`: no pill, no reserved space. To publish one, set the value in this config, nothing else. Allowed: `idea`, `in_development`, `pilot`, `live`, as enum `App\Enums\StartupProjectStatus` (CLAUDE.md requires one; config holds the string). Render `x-status-pill` only when non-null; `ui.status.*` already exists in 3 locales. A test asserts each non-null value is in the enum, because the pill also accepts `coming_soon`. When a project gets `pilot` or `live`, `content-i18n` also revises its "planned" wording.

**"Claude AI" badge.** A `tag` with `border border-line rounded-full px-2.5 py-0.5`, never `x-status-pill`. Rendered when `claude` is true.
- RSG Insight: `true`. Requirements §7 says "Claude-powered".
- RSG Docs AI, RSG Guard: `false` until the owner confirms. §7 does not say so; only `home.md` §4.9 and the theme's generic "AI layer · powered by Claude" do. `home.md` §4.9 follows this config.

**Roadmap rules.** No date, quarter, year or duration. Do not use `x-step-list` or `highlight`: both mark the first item, implying "current phase". "Insight pilot" and "Hub MVP" are plan text from §7, never pills. **RSG Kiosk has no phase in §7, so it stays out of the roadmap** (owner question 2).

| Key (`startup.`) | en |
|---|---|
| `hero.eyebrow` | Startup |
| `hero.title` / `.accent` | Our startup direction: / an AI-native retail ecosystem |
| `hero.lead` | We plan 12 connected projects in four layers, and we are looking for pilot partners. |
| `hero.secondary` | See the roadmap |
| `vision.eyebrow` / `.title` | 01 Vision / One connected system for retail |
| `vision.one_base.title` / `.text` | One base / RSG Hub is planned as a device server with one product and price base, kept in sync. |
| `vision.connected.title` / `.text` | Connected / RSG Connect is planned to link 1C, Frontol, fiscal and payment systems. |
| `vision.ai.title` / `.text` | AI-native / Sales analysis, document processing and loss prevention are planned as part of the system. |
| `projects.eyebrow` / `.title` / `.lead` | 02 Projects / Four layers, 12 projects / The planned projects of our startup direction. |
| `layers.{core,devices,mobile_online,intelligence}` | Core / In-store devices / Mobile and online / Intelligence and security |
| `projects.items.{hub,connect}` | Device server, one product and price base, sync / 1C, Frontol, fiscal and payment connectors |
| `projects.items.{pos,scale,shelf,selfcheck,kiosk}` | Android and desktop, offline / PLU to scales / ESL and price checkers / Self-checkout with weight control / Self-service kiosks |
| `projects.items.{mobile,shop}` | PDA app for receiving, inventory and labels / Online shop on the same catalog |
| `projects.items.{insight,docs_ai,guard}` | Sales analyst / Invoices and import documents to data / Audit log, roles, AI loss prevention |
| `badge.claude` | Claude AI |
| `roadmap.eyebrow` / `.title` / `.lead` | 03 Roadmap / Planned phases / The order we plan to work in. These are plans, not dates, and they can change. |
| `roadmap.phases.{1,2,3}.name` | Phase 1 / Phase 2 / Phase 3 |
| `roadmap.phases.1.items` | RSG Connect; RSG SelfCheck; RSG Mobile; RSG Insight pilot |
| `roadmap.phases.2.items` | RSG Hub MVP; RSG Scale; RSG Shelf |
| `roadmap.phases.3.items` | RSG POS; RSG Shop; RSG Guard; RSG Docs AI |
| `pilot.title` / `.lead` | Become a pilot partner / Tell us about your business and we will discuss a pilot with you. |
| `cta.pilot` / `.pilot_short` | Become a pilot partner / Become a pilot |

**CTAs**, all type `startup_pilot`: hero primary `cta.pilot`, `startup_hero`; hero ghost `hero.secondary` → `#roadmap`; pilot band primary `cta.pilot`, `startup_final`; header `cta.pilot_short`, `startup_header`; sticky `cta.pilot`, `startup_sticky`. `content-i18n`: change `lead_form.heading.startup_pilot` to "Become a pilot partner" in all locales.

**Phone:** chips wrap. Layer title above its cards, cards 1 column. Phases stack in order. Check the header CTA at 700px in uz; if it wraps, hide it below `lg`.

**Acceptance**
- [ ] 4 layers and 12 projects in §7 order.
- [ ] All statuses `null`: no pill and no empty badge row. One status set in config: exactly one pill, with text. A feature test covers both.
- [ ] Claude AI badge on RSG Insight only, until the owner confirms more.
- [ ] Roadmap: 3 phases, 11 items, no Kiosk, no date, no emphasis on the first phase.
- [ ] No present-tense availability claim on any project.
- [ ] All pilot CTAs store `type=startup_pilot`; `#pilot` and `#roadmap` resolve from home.

## 5. Global acceptance

- [ ] Correct at 360 / 700 / 1000 / 1160 in uz, ru, en and both system themes, with no horizontal scroll.
- [ ] One h1, ordered headings, `//` hidden from AT, one primary per band, targets ≥ 48px, focus visible on panels.
- [ ] Max 2 panels per page, never adjacent. No hard-coded hex, new token, table, package or font.
- [ ] A feature test per page: 200 in each locale, lead links carry type and source. `HomePageTest` and `LayoutTest` still pass.
- [ ] No `[PLACEHOLDER` in any `lang/` file or in production HTML.
