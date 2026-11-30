# Home page spec (`/{locale}`)

Status: draft v1, 2026-11-03 (ui-ux-designer). For `frontend-blade`, `content-i18n`, `laravel-backend` (data queries) and `qa-reviewer`.
Depends on: `direction.md` (same folder), `rsg-design-system` skill, `.claude/docs/design/theme.html`, mockup `.claude/docs/design/mockups/home.html`.
Roadmap: Stage 6 "Home". Sections that need catalog data (featured, categories, industries, partners) are built in Stage 6 on top of the Stage 4 product card. The lead form is built in Stage 5.

---

## 1. Goal and audience

**Job of the page:** in 5 seconds a visitor knows that RSG SOFT (1) sells and implements business software from POS to ERP, (2) builds custom systems and integrations, (3) supplies and services barcode/POS hardware, for businesses in Uzbekistan. In 30 seconds they have found their path: a product, a direction, or a person to talk to.

**Audience (requirements §1):** owners and IT managers of shops, chains, warehouses, restaurants, pharmacies, manufacturers. Uzbek or Russian first. Mostly on phones.

**Three visitor temperatures and one path each:**

| Visitor | What they need | Path on the home page | Lead type |
|---|---|---|---|
| Cold (just looking, does not know what to choose) | Orientation, plain words, something useful to take away | What we do, Industries, How we implement, Guide/checklist (if the owner supplies it), FAQ | `consultation` (soft wording) |
| Warm (comparing options) | Products, prices guidance, compare, proof | Featured solutions, categories, "All solutions", partners, cases | `price`, `demo` |
| Hot (ready to talk) | Fastest contact | Hero primary CTA, header CTA, sticky phone CTA, lead form, phone/Telegram links | `consultation`, `demo` |

**One primary CTA per view.** The primary (red) button in every section is the next step for that section. Everything else is ghost or a text link.

---

## 2. Section order

Backgrounds follow a rhythm: `panel` = dark tech panel (see `direction.md`, the `.hero-tech` tokens promoted to a reusable `.panel-dark` class), `bg` = page background, `surface` = white band (`bg-surface`, cards inside use `bg-bg`).

| # | Section | Band | Job | Content source | Built in |
|---|---|---|---|---|---|
| 1 | Hero | panel | What RSG sells, for whom, the next step | `lang/*/home.php` | now (fix list in review) |
| 2 | Partner strip | surface | Instant credibility: whose software we sell | DB `vendors` (active, confirmed `partner_level`) | Stage 6, **hidden until owner confirms vendors** |
| 3 | What we do (4 directions) | bg | Route visitors to the right direction | `lang/*/home.php` | now (change 3 to 4 cards) |
| 4 | Featured solutions | surface | Show real products; MoySklad is the reference card | DB `products` (`is_featured`, published) | Stage 6, after Stage 4 product card |
| 5 | Find by task and industry | bg | Self-service entry into the catalog | DB `categories`, `industries` | Stage 6 |
| 6 | How we implement | surface | Reduce risk: concrete steps from audit to support | `lang/*/home.php` (steps from requirements §6) | Stage 6 |
| 7 | Auto-ID hardware and service | bg | Hardware buyers find their path; cross-sell | DB `hardware_types` + `lang` (packages) | Stage 6 |
| 8 | Trust: numbers, cases, reviews, certificates | surface | Proof | **Owner data only.** Hidden while empty | Stage 6, blocks appear as data arrives |
| 9 | Startup teaser | panel | Show the product vision, recruit pilot partners | `lang` + confirmed statuses | Stage 6 |
| 10 | Ways to start (cold / warm / hot) | bg | Give every temperature a next step | `lang`; guide file from owner | Stage 6 |
| 11 | FAQ | surface | Remove objections, SEO (FAQPage schema) | `lang`, **answers confirmed by owner** | Stage 6, optional |
| 12 | Lead form + contacts | bg | Convert | Stage 5 form component; contacts from owner | Stage 5 / 6 |
| 13 | Footer (global) | surface | Company details, legal, full navigation | Owner data, `lang/*/ui.php` | layout change, Stage 6 |

Why this order: proof (2) right under the promise (1); routing (3) before depth (4–7); risk reduction (6) before the ask; trust (8) right before the asks (10–12); the Startup teaser (9) sits late because it is a future product and must not confuse the 5-second message ("RSG sells and implements software today").

Anchor ids (for in-page links and the header CTA): `#solutions`, `#how`, `#auto-id`, `#trust`, `#startup`, `#start`, `#faq`, `#request`.

---

## 3. Global elements on this page

### 3.1 Header (layout change, all pages)
- Add a **header CTA** at `md` and up: small primary button "Get a consultation" (see copy table) linking to `#request` on the home page and to the contact page elsewhere. Height 40px visually, 48px hit area (`min-h-12` on the link, the visible pill can be `h-10` inside). Order: logo, nav, language switcher, CTA.
- When the owner supplies a phone number: show it at `lg` as a mono `tel:` link left of the CTA (`font-mono text-[0.9rem]`).
- 700–999px: logo, language switcher, CTA, menu button. If it does not fit at 700px, drop the CTA text to "Request" (`ui.cta.short`) rather than wrapping.
- Language switcher: links `min-h-12 min-w-12` on phone (currently `min-h-10`, below the project's 48px rule).

### 3.2 Sticky mobile CTA (<700px)
- Hide it while the hero CTA group or the lead form is on screen: add `data-hide-mobile-cta` to the hero CTA wrapper and to the form section (the JS already supports it).
- Two buttons in one row: primary "Get a consultation" (`#request`) 1fr + ghost square 48px icon button "Call" (`tel:`) when a phone number exists. Until then: one full-width button.
- States: default; hidden (`hidden` attribute, no animation needed, or `translateY(110%)` with `motion-safe` transition 200ms); focus ring visible above the bar.

---

## 4. Sections

Each section uses `x-section-header` with an **eyebrow** (mono, `// 0N label` pattern, `//` wrapped in `aria-hidden`), an h2, and an optional lead.

### 4.1 Hero (`.hero-tech`, keep, apply review fixes)

**Content hierarchy**
1. Eyebrow: `// Software · Development · Auto-ID` (the `//` in `<span aria-hidden="true">`).
2. H1 with one accent phrase (`<span class="text-hero-accent">`), max 2 lines on desktop, 3–4 on phone.
3. Lead: one or two short sentences, plain words, names the audience.
4. CTA group: primary + ghost (+ on phone the diagram follows).
5. Capability line (mono chips, facts only): `POS · ERP · CRM · WMS`, `1C · fiscal · payments`, `scanners · printers · PDA`. Rendered as a `<ul>` of `tag`-style chips with `border-line`. No numbers, no claims.
6. Right column: the network diagram.

**Copy (proposal, `content-i18n` to finalise; uz needs native check)**

| Key | en | ru | uz |
|---|---|---|---|
| `hero.title` | Business software and hardware, **set up and supported** | ПО и оборудование для бизнеса — **с внедрением и поддержкой** | Biznes uchun dastur va uskunalar — **oʻrnatish va qoʻllab-quvvatlash bilan** |
| `hero.lead` | We select, sell and implement software from POS to ERP, build custom systems and integrations, and supply barcode scanners, printers and POS terminals. For shops, warehouses, restaurants and pharmacies in Uzbekistan. | Подбираем, продаём и внедряем ПО от кассы до ERP, разрабатываем системы и интеграции, поставляем сканеры, принтеры и POS-терминалы. Для магазинов, складов, ресторанов и аптек в Узбекистане. | POS'dan ERP'gacha dasturlarni tanlaymiz, sotamiz va joriy qilamiz, tizim va integratsiyalarni ishlab chiqamiz, skaner, printer va POS-terminallarni yetkazib beramiz. Oʻzbekistondagi doʻkon, ombor, restoran va dorixonalar uchun. |
| `hero.primary` | Get a consultation | Получить консультацию | Maslahat olish |
| `hero.secondary` | Browse solutions | Смотреть решения | Yechimlarni koʻrish |

The bold phrase is the accent span. "Set up and supported" is the differentiator of an implementer versus a marketplace; it is a description of what RSG does, not a claim. If the owner prefers the current H1, keep it and still add the accent on "from POS to ERP".

**Primary CTA decision:** the home hero uses **consultation**, not demo. RSG sells many products, services and hardware; "demo" only fits software and asks "demo of what?". Demo stays the primary CTA on product pages. Owner to confirm (open question 1).

**CTA behaviour**
- Primary → `#request` on the same page (form preset `type=consultation`, `source=home-hero`). Until Stage 5: link to `route('contact')` as now, but the contact page must show phone/Telegram before go-live.
- Secondary → `route('solutions.index')`.

**Diagram (SVG) spec**
- Hub "RSG" + 6 nodes. Labels translated: POS, ERP, CRM, 1C (not translated), Scanner/Сканер/Skaner, Printer/Принтер/Printer, via `lang/*/home.php` `hero.nodes.*`.
- Colours from CSS classes, not attributes: `.hero-node { fill: var(--rsg-surface); stroke: var(--rsg-line) }`, `.hero-node-text { font-family: var(--font-mono); fill: var(--rsg-ink) }`, `.hero-hub { fill: var(--rsg-red) }`. This makes the panel tokens the single source.
- `viewBox="-4 -4 368 328"` so edge strokes are not clipped.
- Optional sub-labels (mono 10px, muted) under nodes at `lg`: `software`, `integration`, `hardware` grouping. Nice-to-have.
- Accessibility: keep `aria-hidden="true"` (the lead and chips carry the same information).
- Motion: pulses run **2 iterations** (4.8s) on load, then stop (WCAG 2.2.2). Optional: replay once on `:hover` of the diagram (pointer only). `prefers-reduced-motion: reduce` → no pulses at all, static red lines at 35% opacity (as now).
- Phone: diagram `max-w-[300px]`, after the CTAs and chips. Never above the H1.

**States:** buttons as in the design system with the token fixes in the review (hover darkens, does not brighten). Focus ring on dark panel: 2px `--rsg-red` (#e51932, 3.9:1 against #17151a, passes 3:1 non-text).

**Responsive**
- 360: one column. Padding `py-8`. Order: eyebrow, H1 (2.15rem), lead, CTAs stacked full width, chips (wrap), diagram (≤300px). Primary CTA must be above the fold on a 360×640 screen with the header (64px): keep H1 ≤ 4 lines and lead ≤ 5 lines at 360px; measured in the mockup.
- 700: CTAs side by side; H1 3rem; diagram centred, max 380px.
- 1000: two columns `1.1fr 0.9fr`, H1 3.8rem (consider 3.4rem when the uz H1 exceeds 3 lines; uz strings are ~20% longer).
- 1160: container max, no change.

**Acceptance criteria**
- [ ] One h1. Eyebrow `//` hidden from screen readers.
- [ ] H1 headings in ru render in one font family (no Chakra/Segoe mix): see review M2.
- [ ] Node labels translated in uz/ru/en.
- [ ] No hard-coded hex in the Blade SVG.
- [ ] Pulse animation stops after ≤ 5s; none under reduced motion.
- [ ] At 360×640, the primary CTA is fully visible without scrolling, and the sticky CTA is hidden while the hero CTA is visible.
- [ ] Text contrast ≥ 4.5:1 for all hero text in both system themes.

### 4.2 Partner strip (conditional)

**Job:** show whose software RSG sells. MoySklad first once the partner level is confirmed.
**Source:** `vendors` where `is_active` and `partner_level` set, ordered by `sort_order`, with logo. Max 8 on desktop.
**Component: vendor logo tile**
- 120×48 logo box, `object-contain`, greyscale(1) opacity .8 by default; colour on hover/focus (motion-safe 150ms). Under the logo, the partner level as a `tag` ("Certified partner" / "Reseller") **only if confirmed**.
- Link to `/{locale}/vendors/{slug}` when Stage 4 vendor pages exist; otherwise a plain `<li>`.
- States: default, hover (colour), focus-visible (ring), empty (section not rendered), loading n/a (server-rendered).
- Logo `<img>` has `alt="{vendor name}"`, width/height set, `loading="lazy"`.
**Responsive:** 360: horizontal scroll row with `scroll-snap`, 2.5 tiles visible, plus "All partners" link; 700: 4 per row; 1000+: up to 8 in one row.
**Acceptance:** not rendered when there are 0 eligible vendors; no vendor appears without owner confirmation; no "official partner" wording unless that exact level is confirmed.

### 4.3 What we do (4 directions)

**Change:** 3 cards → 4 (requirements §6: software / development / Auto-ID / service). Grid: 1 → 2 (`md`) → 4 (`lg`). Fixes the tablet single-column problem.

| # | Title (ui key) | Text (home key) | Link | Icon |
|---|---|---|---|---|
| 01 | Software | from POS to ERP, local and global vendors | solutions | monitor |
| 02 | Development | Laravel web systems, CRM/BI, e-commerce, PDA apps, integrations with 1C, POS, fiscal and payment systems | services | code |
| 03 | Auto-ID hardware | scanners, label/receipt printers, PDA, POS terminals, scales | auto-id | barcode |
| 04 | Implementation and support | setup, data migration, training, repair and support | services#support | wrench / life-ring |

Card 02 title should say **Development** (`ui.nav.development` new key), not "Services": the text is about development; "Services" stays the nav/page name. Card 04 text must be confirmed by the owner (which support services RSG really offers: training? data migration? SLA?). Mark `[PLACEHOLDER]` until confirmed.

**Component: direction card (`.card-tech`)** — existing markup is good. Spec:
- Whole card is one link. Accessible name: keep it short by putting `aria-labelledby` on the link pointing to the h3 id, and `aria-describedby` to the text. Avoids a 40-word link name.
- Default: `bg-surface border-line`, corner brackets at 45% opacity.
- Hover (pointer): border red, brackets 100%, glow shadow, `translateY(-2px)` motion-safe, arrow `translate-x-1`.
- Focus-visible: same as hover **but no box-shadow ring**; rely on the global 2px outline (avoid outline + ring + border triple).
- Active: `translateY(0)`, shadow off.
- Disabled / error / empty / loading: n/a (static content).
- Card number `01` mono, aria-hidden.
**Acceptance:** 4 cards; 2×2 at 700–999; 4 in a row at ≥1000 with equal heights; arrow and number decorative; each card ≥ 48px tall hit area (it is).

### 4.4 Featured solutions

**Job:** turn "they sell software" into concrete products. MoySklad is the reference card and the first real one.
**Source:** `Product::published()->where('is_featured', true)` with vendor, category; order `sort_order`; limit 6. Eager-load vendor and category (no N+1).
**Component: product card** (the Stage 4 catalog card, reused; spec it once in the catalog spec, summary here):
- Top row: vendor logo 32px (or vendor name as `tag`) + category `tag`.
- Product name h3. Tagline (≤120 chars, 2 lines clamp).
- Chips: deployment (`cloud` / `on_premise` / `hybrid`), platforms (icons + text), UI languages (`UZ RU EN` mono).
- Price line from `PriceFormatter` (`from 1 200 000 so'm / month` or "Price on request"). Mono, tabular numbers.
- Actions: ghost "Details" (link to product page) + text "Compare" checkbox (Stage 4). On the home page, hide Compare (keep it in the catalog) so each card has one action.
- Referral products: action "Try" → `/go/{slug}` with `rel="sponsored nofollow"` (roadmap Stage 3 note), shown as a ghost button, plus "Details".
- `coming_soon`: status pill "Coming soon", no price, action "Ask" (lead `consultation`).
- States: default; hover (border red, no lift needed); focus-visible on the Details link; **empty** (0 featured: render the section with 1 wide card "We are filling the catalog. Tell us what you need" + consultation CTA, or hide; choose hide in production, show in local); **loading** n/a; **image error**: vendor name text instead of logo.
- Section CTA: ghost "All solutions" → catalog (primary is not used here; the hero primary is still the main ask).
**Responsive:** 360: 1 column, max 3 cards then "All solutions"; 700: 2 columns; 1000: 3 columns.
**Acceptance:** only `active`/`coming_soon` products; no price shown that is not in the DB; MoySklad card follows `.claude/docs/content/moysklad/texts-draft.md`; query count constant regardless of cards.

### 4.5 Find by task and industry

Two blocks in one section.
**A. By task (categories):** chip grid of top-level categories (POS, ERP, Accounting, WMS, CRM, E-commerce, HoReCa, Pharmacy, BI, RSG products). Chip = link `min-h-12`, mono label + product count in muted (`POS · 4`). Hide categories with 0 published products. Link: `/{locale}/solutions/{category}`.
**B. By industry:** cards with icon + industry name + one line of text (lang, `[PLACEHOLDER]` until owner approves the lines). Link: catalog filtered `?industry={slug}`. Later: real industry landing pages (MoySklad checklist item "MoySklad for retail/wholesale/production/marketplaces"); open question 4.
- States: chip default (border-line, bg-surface), hover (border-ink), focus-visible ring, active/current n/a, empty (block hidden).
- Responsive: chips wrap at all sizes; industry cards 2 columns at 360 (compact, icon + name only), 4 at 700, 4 at 1000 (8 items = 2 rows).
**Acceptance:** counts match published products; no empty categories; links keep the locale prefix.

### 4.6 How we implement

**Job:** reduce perceived risk. Steps from requirements §6: **Audit → Proposal → Pilot → Installation → Support.**
**Content:** `lang/*/home.php` `how.steps.{n}.title/text`. Each step text = what RSG does + what the client gets. Durations or prices **only if the owner provides them** (`[PLACEHOLDER: typical duration]`).
**Component: step list** (`<ol>`)
- Mono step number `01`–`05` in a 40px square with `border-line`, connecting 1px line between steps (horizontal at `lg`, vertical at phone). The current/first step's square is red-filled for emphasis. Decorative lines are CSS borders, not images.
- No interactive states (static), except the section CTA.
- Section CTA: primary "Start with an audit" → `#request` (preset `consultation`, `source=home-how`). This is the only primary in this view.
**Responsive:** 360: vertical timeline, number left, text right; 700: vertical with wider text; 1000: 5 columns horizontal with the connector line through the numbers.
**Acceptance:** semantic `<ol>`; connector lines hidden from AT; reading order matches visual order.

### 4.7 Auto-ID hardware and service

> **Override, owner 2026-11-30:** RSG SOFT does not sell equipment. It sets up, repairs and integrates it and writes drivers. This section is titled "Auto-ID equipment: service and integration". There are no packages, no "Pick hardware" and no "Request a price": the only button is "About Auto-ID service" → `/auto-id`, plus the "Request service" link. Where the text below disagrees, this note wins.

**Job:** hardware buyers (often hot: "my scanner is broken", "I need 5 printers") find a path fast.
**Content:** hardware types from DB (`hardware_types`, seeded generic list) as compact tiles with a line icon and the name; packages from requirements §6 (store, warehouse, marking, self-service) as 4 cards with a `tag` and 2–3 items (`[PLACEHOLDER]` text until owner approves what each package includes; no prices, no brand names unless confirmed).
**Repair and setup line:** one row with a wrench icon, "Setup and repair of barcode/POS hardware" + text link "Request service" (lead `consultation`, `source=home-auto-id-service`).
- CTA: primary "Pick hardware" → `/auto-id`; ghost "Request a price" → `#request` preset `price`. Use **one primary**.
- Optional visual: the ESL price-tag card from `theme.html` (red left stripe, barcode bars, mono meta) as a signature element. Show it with clearly fictional sample data and the note "Example" (no real product/price claims).
**States:** tiles are links to `/auto-id#{slug}` (hover border-ink, focus ring); empty: section still renders packages from lang.
**Responsive:** tiles 3 per row at 360 (icon over name, 0.88rem), 5 at 700, 9 in one row at 1000 or 5+4; packages 1 → 2 → 4.

### 4.8 Trust (owner data only)

Render each sub-block **only when real data exists**. In `local` env render a dashed placeholder box with the `[PLACEHOLDER: …]` label so the owner sees the gap; in production render nothing.

| Block | Data needed from owner | Component |
|---|---|---|
| Numbers | e.g. years in business, implementations, stores served, hardware units serviced. Exact numbers + "as of" date | 3–4 stat tiles: Chakra Petch 2.5rem tabular number, mono label, source/date note |
| Cases | client (name or anonymised "chain of N stores" with permission), task, solution, result, photo/screenshot | case card: industry tag, h3, 3 rows "Task / Solution / Result", link to case page (later) |
| Reviews | real text, person, role, company, permission, optional photo | quote card, no stars unless a real rating source |
| Client logos | logo files + permission | same tile as partner strip |
| Certificates / partner statuses | scans or official badges, partner level per vendor | thumbnail opens the full image in a native `<dialog>` |
| Company details | legal name, STIR (INN), registration, address, bank details (for the footer/requisites page) | footer and Contact page |

**Acceptance:** zero invented content; every number has a date or source; production build renders no `[PLACEHOLDER]` text in this section.

### 4.9 Startup teaser (panel)

**Job:** show that RSG builds its own AI-native retail products and invite pilot partners, without confusing the main offer.
**Content:** eyebrow `// Startup`, h2, one sentence, the 4 layers (Core, In-store devices, Mobile and online, Intelligence and security) as 4 mono-labelled columns listing project names; status pills **only for statuses the owner confirmed** (requirements §7); "Claude AI" badge on Insight, Docs AI, Guard (owner to confirm the badge wording).
- CTA: primary "Become a pilot partner" → `/startup#pilot`; text link "See the roadmap" → `/startup#roadmap`.
- Diagram option: reuse the hub-and-spoke SVG with "RSG Hub" as the hub (vertical on phone, as in `theme.html` `.mdiag`).
**States:** project names are plain text (no links until project pages exist); pills follow the status-pill component.
**Responsive:** 360: layers stacked, each a compact list; 700: 2×2; 1000: 4 columns.

### 4.10 Ways to start (cold / warm / hot)

Three cards side by side; the hot card is highlighted (`border-red`) and is the only primary button.
| Card | Text | CTA |
|---|---|---|
| Not sure yet | Read our guide to choosing software for a shop | ghost "Get the guide" (lead `consultation` with `source=guide` → PDF sent by manager, or direct download). **Requires an owner-approved guide; hide the card until it exists.** |
| Comparing | See products and prices, compare up to 3 | ghost "Compare solutions" → catalog |
| Ready | Talk to a specialist: we answer in [PLACEHOLDER: response time] | primary "Get a consultation" → `#request` |

Telegram and phone links under the cards when available (`t.me/...`, `tel:`), mono.
**Responsive:** 1 → 3 columns at `md`.

### 4.11 FAQ (optional)

5–7 questions from the owner (examples to ask: "Do you work outside Tashkent?", "Can you connect our existing 1C?", "Do you repair hardware you did not sell?", "How long does implementation take?", "What do I need for a demo?"). **Answers only from the owner.**
**Component:** native `<details>/<summary>`, `min-h-12` summary, chevron rotates (motion-safe), works without JS. Add `FAQPage` JSON-LD in Stage 7 only with final answers.
**States:** closed, open, hover (text-red-text), focus-visible.

### 4.12 Lead form + contacts (Stage 5 component)

**Layout:** two columns at `lg` (`0.9fr 1.1fr`): left = section header + contacts; right = form card (`bg-bg` on a surface band, or `bg-surface` on bg). Phone: header, form, then contacts.
**Fields:** name*, phone* (`type=tel`, `inputmode=tel`, placeholder `+998 90 123 45 67`, mask-free), company, stores count (`1`, `2–5`, `6–20`, `20+`), interest (select: Software / Development / Auto-ID / Support / Startup pilot → maps to lead type + note), message, **consent checkbox, unticked by default, required; submit disabled until ticked** (MoySklad checklist), with a link to the privacy policy (legal text and the Uzbek law reference from the owner; open question 6). Honeypot `website`. Hidden `source_url`, `utm`.
**States:**
- Default; focus (2px red outline, border transparent).
- Error: red-text message under the field, `aria-invalid="true"`, `aria-describedby` to the error id; summary at the top with links to fields when ≥2 errors; focus moves to the first invalid field.
- Disabled submit: `opacity-60`, `aria-disabled`, tooltip-free helper text under the button: "Tick the consent box to send".
- Loading: button text "Sending…", spinner icon (static under reduced motion), fields `readonly`, no double submit.
- Success: replace the form with a `status-message` success block (`role="status"`), what happens next ("A manager will call you within [PLACEHOLDER: time]"), and Telegram link.
- Server error / rate limited: error `status-message` with the phone number as fallback.
**Contacts block:** phone (`tel:`), email (`mailto:`), Telegram (`https://t.me/...`), address with map link, working hours. Values in mono, `user-select: all`. All `[PLACEHOLDER]` until the owner supplies them.
**Mobile:** sticky CTA hidden while the form is on screen (`data-hide-mobile-cta`).
**Acceptance:** feature test per state; labels on every input; tab order logical; submit blocked without consent (server-side too); lead appears in admin and Telegram.

### 4.13 Footer (global, layout change)

Four columns at `lg` (2 at `md`, 1 at phone):
1. Brand: logo image + "RSG SOFT", one-line description (`ui.footer.tagline`), language switcher.
2. Solutions: Software, Development, Auto-ID, Support (same labels as the header dropdown).
3. Company: Startup, Partners (when live), Contact, Privacy policy, Requisites (when live).
4. Contacts: phone, email, Telegram, address, hours, as **links**.
Bottom row: `© {year} {legal name} · STIR {number}` and "Made in Uzbekistan" only if the owner wants it.
Remove "Pages" as a heading (generic). `dt` labels use `text-red-text` (see token fix).

---

## 5. Global acceptance criteria (QA)

- [ ] 5-second test (owner + 3 people outside the team, uz and ru): they can say what RSG sells, for whom, and where to click.
- [ ] One primary (red) button per viewport-height section; hero, steps, Auto-ID, Startup, Ways-to-start, form each have exactly one.
- [ ] All text ≥ 4.5:1 (large ≥ 3:1) in light and dark system themes, including hover and active states (use the new `red-fill` / `red-text` tokens).
- [ ] All tap targets ≥ 48×48 (project rule), keyboard reachable, visible focus.
- [ ] No animation runs longer than 5s without a way to stop; nothing animates under `prefers-reduced-motion: reduce`.
- [ ] Mobile Lighthouse ≥ 90 performance/accessibility/SEO; CLS < 0.05 (font fallback metrics), LCP element = H1 text.
- [ ] No `[PLACEHOLDER]` or `[DEMO]` visible in production; list remaining ones in the Stage 7 audit.
- [ ] Each section renders correctly at 360 / 700 / 1000 / 1160 in uz, ru and en (uz is the longest).
- [ ] No N+1 on featured, categories, industries, partners (query count test).
