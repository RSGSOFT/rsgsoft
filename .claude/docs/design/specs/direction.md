# RSG SOFT design direction (all public pages)

Status: draft v1, 2026-11-03 (ui-ux-designer). Short enough to paste into the `rsg-design-system` skill under a "Direction" heading. Tokens and components stay defined in the skill and `theme.html`; this file says how to use them.

## 1. The idea in one line
**"Engineering-grade, not decorated."** RSG looks like a company that wires real systems together: precise lines, grids, mono data labels, connected-system diagrams and real product UI. Red is a signal, not a background.

## 2. Five rules
1. **Clarity first.** Every page answers in the first screen: what this is, for whom, the next step. One h1, one primary (red) button per section.
2. **Tech feel comes from system, not effects.** Allowed: dot/grid patterns, 1px lines, corner brackets, hub-and-spoke diagrams, mono eyebrows `// 01 Label`, tabular numbers, real screenshots, the ESL price-tag card. Not allowed: stock photos of handshakes/servers, glitch/neon/"cyber" clichés, 3D blobs, parallax, particle backgrounds, auto-playing video, glassmorphism.
3. **Facts or placeholders.** No invented clients, numbers, partner levels, prices, reviews, certificates. Trust blocks render only when the owner supplied data; in local env they show a dashed `[PLACEHOLDER: …]` box.
4. **Mobile-first, uz/ru first.** Design at 360px with the **Uzbek** string (longest) and the **Russian** string (Cyrillic). English is the shortest and hides problems.
5. **Accessible by default.** WCAG 2.2 AA in both system themes and in every state (hover/active included), 48px targets, keyboard, `prefers-reduced-motion`.

## 3. Surfaces and rhythm
- Three band types: `bg` (page), `surface` (white/dark-surface band, cards inside use `bg-bg`), `panel` (dark tech panel: `#17151a` + dot matrix + one red glow, same in light and dark themes).
- Use `panel` at most twice per page (hero, plus one feature band such as Startup). Never two panels in a row.
- Promote the hero overrides to a reusable class `.panel-dark` (tokens: surface `#1c191e`, ink `#f3f0f2`, muted `#a8a1ab`, line `#3a363f`, red `#e51932`, accent text `#ff6b7d`). Pages use the class; nobody hard-codes these hex values in Blade.
- In dark system theme the panel sits on `#121014`; give it a 1px `--rsg-line` bottom border and keep the glow so it still reads as a separate band.

## 4. Colour usage (with proposed token additions)
| Token (new) | Light | Dark | Use |
|---|---|---|---|
| `--rsg-red` (existing) | `#e51932` | `#f0364d` | borders, icons, focus ring, decorative lines, hub fill |
| `--rsg-red-fill` | `#e51932` | `#e51932` | primary button and active pill **background** (white text 4.65:1 in both themes; `#f0364d` gives only 3.93:1) |
| `--rsg-red-fill-hover` | `#c8142b` | `#c8142b` | primary hover/active (5.85:1). Hover darkens; never `brightness-110` (3.9:1) |
| `--rsg-red-text` | `#c8142b` | `#ff6b7d` | red **text**: eyebrows, active nav, link hover, footer labels, error text, pill text (≥ 4.99:1 on bg, surface and red-soft in both themes) |
| `--rsg-ok-text` | `#176f47` | `#4cc488` | "live" pill text on ok-soft (current light `#1e8a55` on `#e3f4ea` is 3.81:1) |
Tailwind names: `bg-red-fill`, `hover:bg-red-fill-hover`, `text-red-text`, `text-ok-text`. Rule: `text-red` is for icons only; text uses `text-red-text`.

## 5. Typography
- Display: Chakra Petch for **Latin** headings (uz, en). It has no Cyrillic: for `:lang(ru)` headings use IBM Plex Sans 600 with `letter-spacing: -0.015em` so a heading never mixes two typefaces. (Alternative needing approval: a display face with Cyrillic.)
- Body: IBM Plex Sans 400/500/600. Mono: IBM Plex Mono 400/500 for eyebrows, tags, chips, data, prices, step numbers, diagram labels (also inside SVG, via CSS class, not `ui-monospace`).
- One accent phrase per h1 (`text-hero-accent` on panels, `text-red-text` on light bands). No accents in h2.
- Uzbek typography: use `ʻ` (U+02BB) in oʻ/gʻ and `ʼ` (U+02BC) for the tutuq belgisi consistently across all `lang/uz` files (today `home.php` uses `'`, `ui.php` uses `ʻ`). `content-i18n` decides the suffix style after Latin abbreviations (`POS'dan` vs `POS dan`) once and applies it everywhere.

## 6. Components and patterns to reuse
- Section header: eyebrow `// 0N Label` (the `//` is `aria-hidden`), h2, optional lead ≤ 62ch.
- `.card-tech` for navigational cards (corner brackets, glow on hover, lift only under `motion-safe`); plain `x-card` for content cards. Focus = global outline only (no extra ring).
- Product card (Stage 4) is the single card for software everywhere (home featured, catalog, vendor page). MoySklad is the reference content.
- Chips: mono, `border-line`, `min-h-12` when they are links.
- Diagrams: inline SVG, token-coloured via classes, translated labels, `aria-hidden` when the text says the same thing, otherwise `role="img"` + `aria-label`. Vertical layout on phones.
- Stat tile, case card, quote card, logo tile: only with owner data (see home spec §4.8).
- Forms: the Stage 5 component; consent checkbox unticked and required; success replaces the form.

## 7. CTA system
| Intent | Label (en) | Lead type | Where |
|---|---|---|---|
| Hot, general | Get a consultation | `consultation` | home hero, header, sticky phone bar, service pages |
| Hot, product | Request a demo | `demo` | product pages, featured product cards |
| Warm | Request a price / Compare | `price` / none | product cards, catalog, Auto-ID |
| Cold | Get the guide (owner content) | `consultation` + `source=guide` | home, articles later |
| Startup | Become a pilot partner | `startup_pilot` | Startup page/teaser |
Every CTA link carries `source` (page + section) for analytics and the lead record.

## 8. Motion
- Allowed: 150–200ms hover transitions, a 2px lift on cards, a short pulse along diagram lines that **stops within 5s** (WCAG 2.2.2), accordion chevrons.
- Everything under `motion-safe:` / `@media (prefers-reduced-motion: no-preference)`; the reduced version is static, never just slower.
- No scroll-triggered reveal animations for content (they delay reading and hurt LCP/CLS).

## 9. Responsive
- Breakpoints 360 (design base) / 700 (`md`) / 1000 (`lg`) / 1160 (container). Grids 1 → 2 → 3/4. Prefer 2 or 4 items in a row over 3 when the tablet layout would leave an orphan.
- Primary CTA above the fold at 360×640 on every landing page. The sticky phone CTA hides while an on-page CTA group or form is visible.

## 10. Performance budget
- No new fonts/libraries without approval. Fonts: subset files must declare `unicode-range` (import the fontsource weight files such as `@fontsource/ibm-plex-sans/400.css`, which include ranges, instead of `latin-400.css` + `cyrillic-400.css`, which do not). Preload the Chakra Petch 700 Latin file (LCP h1). Add fallback metric overrides (`size-adjust`, `ascent-override`) to avoid CLS on font swap.
- Inline SVG for icons and diagrams; images with width/height, `loading="lazy"` below the fold, WebP thumbnails.
- Public CSS separate from admin CSS when the bundle grows (today one 76 KB / 15 KB gz file).
