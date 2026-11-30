---
name: rsg-design-system
description: RSG SOFT visual design system — brand colors, light/dark tokens, fonts, breakpoints, spacing and component patterns, and how to set them up in Tailwind CSS 4 and Blade components. Use for any layout, page, component or styling work on the public site.
---

# RSG SOFT design system

Reference page: `.claude/docs/design/theme.html` (open it; it is the source of truth for look and feel). Logo: `.claude/docs/design/rsg-logo.jpg` (white "RSG" on red). Copy the logo to `public/images/` and make a favicon from it.

## Tokens
| Token | Light | Dark | Use |
|---|---|---|---|
| bg | `#F7F5F6` | `#121014` | page background |
| surface | `#FFFFFF` | `#1C191E` | cards, header, alternate section bands |
| ink | `#17151A` | `#F3F0F2` | main text |
| muted | `#5F5A63` | `#A8A1AB` | secondary text |
| line | `#E5E0E3` | `#2F2B33` | borders, dividers |
| red | `#E51932` | `#F0364D` | brand: primary buttons, accents, eyebrows, active states |
| red-ink | `#FFFFFF` | `#FFFFFF` | text on red |
| red-soft | `#FDE8EB` | `#3A161C` | alert backgrounds, icon tiles |
| ok | `#1E8A55` | `#4CC488` | success, "live" status |
| ok-soft | `#E3F4EA` | `#14301F` | success message background |

Fonts: **Chakra Petch** 500/600/700 (headings, numbers on cards), **IBM Plex Sans** 400/500/600 (body), **IBM Plex Mono** 400/500 (eyebrows, tags, data, prices in tables). Fallbacks: `"Segoe UI", system-ui, sans-serif` and `ui-monospace, Menlo, Consolas, monospace`.

## Tailwind 4 setup (`resources/css/app.css`)
```css
@import "tailwindcss";

:root {
  --rsg-bg:#F7F5F6; --rsg-surface:#FFFFFF; --rsg-ink:#17151A; --rsg-muted:#5F5A63; --rsg-line:#E5E0E3;
  --rsg-red:#E51932; --rsg-red-ink:#FFFFFF; --rsg-red-soft:#FDE8EB; --rsg-ok:#1E8A55; --rsg-ok-soft:#E3F4EA;
}
@media (prefers-color-scheme: dark) {
  :root:not([data-theme="light"]) {
    --rsg-bg:#121014; --rsg-surface:#1C191E; --rsg-ink:#F3F0F2; --rsg-muted:#A8A1AB; --rsg-line:#2F2B33;
    --rsg-red:#F0364D; --rsg-red-soft:#3A161C; --rsg-ok:#4CC488; --rsg-ok-soft:#14301F; color-scheme: dark;
  }
}
:root[data-theme="dark"] { /* same dark values as above */ }

@theme inline {
  --color-bg: var(--rsg-bg);
  --color-surface: var(--rsg-surface);
  --color-ink: var(--rsg-ink);
  --color-muted: var(--rsg-muted);
  --color-line: var(--rsg-line);
  --color-red: var(--rsg-red);
  --color-red-ink: var(--rsg-red-ink);
  --color-red-soft: var(--rsg-red-soft);
  --color-ok: var(--rsg-ok);
  --color-ok-soft: var(--rsg-ok-soft);
  --font-display: "Chakra Petch", "Segoe UI", system-ui, sans-serif;
  --font-sans: "IBM Plex Sans", "Segoe UI", system-ui, sans-serif;
  --font-mono: "IBM Plex Mono", ui-monospace, Menlo, Consolas, monospace;
}
@theme {
  --breakpoint-md: 700px;   /* tablet */
  --breakpoint-lg: 1000px;  /* desktop */
}
```
Then use classes like `bg-surface text-ink border-line text-muted bg-red text-red-ink font-display`. Never use Tailwind's default palette colors (`gray-500`, `red-600`…) in views: they don't switch with the theme.

## Layout rules
- **Mobile-first**: write phone styles first, add `md:` and `lg:` only to widen.
- Container: `max-w-[1160px] mx-auto px-4` (16px side gutter minimum).
- Section spacing: `py-13` phone (≈52px), `md:py-18`, `lg:py-22`; sections separated by a 1px `border-line` top border; alternate `bg-surface` bands.
- Grids: 1 column on phone → 2 at `md` → 3 or 4 at `lg`. Use `gap-3` phone, `gap-4` up.
- Tap targets: buttons, inputs, menu links `min-h-12` (48px).
- Sticky header `bg-surface border-b border-line`; on phones a menu button opens a full-width link list; a sticky bottom "Request a demo" bar on phones hides when a form is on screen.

## Type scale
| Element | Phone | md | lg |
|---|---|---|---|
| h1 | 2.15rem | 3rem | 3.8rem |
| h2 | 1.65rem | 2.1rem | 2.5rem |
| h3 | 1.08rem | | |
| body | 16px / 1.6 | | |
| eyebrow | mono 0.74rem, uppercase, tracking 0.12em, red | | |
| tag | mono 0.7rem, uppercase, tracking 0.08em, muted | | |
Headings: `font-display font-bold text-balance leading-tight`.

## Components (Blade, `resources/views/components`)
- **button**: variants `primary` (bg-red text-red-ink), `ghost` (bg-surface border-line), full width on phone inside forms; radius 10px; disabled state `opacity-60`.
- **card**: `bg-surface border border-line rounded-xl p-5`; on `bg-surface` bands use `bg-bg`. Highlighted card: `border-red`, its tag red.
- **product card**: logo/image, vendor name (tag style), product name (h3), tagline, chips (deployment, platforms), price line from `PriceFormatter`, actions "Details" + "Compare" checkbox.
- **status pill**: `idea` (line border, muted), `in_development` (red-soft, red text), `pilot` (red), `live` (ok-soft, ok text). Always text + color, never color alone.
- **eyebrow + section header**: eyebrow, h2, optional lead paragraph (`text-muted`, max 62ch).
- **form field**: label above (muted, 0.88rem), input `min-h-12 rounded-[10px] border-line bg-surface`, focus `outline-2 outline-red`, error text below in red.
- **status message**: success `bg-ok-soft border-ok`, error `bg-red-soft border-red`, `role="status" aria-live="polite"`.
- **language switcher**: pill group UZ / RU / EN, active = red.
- Signature details from the theme worth reusing: the ESL price-tag card with a red left stripe, the hub-and-spoke ecosystem diagram (vertical on phones), mono tags.

## Accessibility and motion
- Visible focus ring (red outline, 3px offset). Labels on all inputs. `aria-expanded` on toggles.
- Animations only under `motion-safe:`; respect `prefers-reduced-motion`.
- Contrast: body text on bg/surface ≥ 4.5:1 in both themes (the tokens above pass).
