---
name: lead-to-telegram
description: How RSG SOFT lead forms work end to end — form component, validation, honeypot, rate limit, saving the lead, queued Telegram notification with retries, and tests. Use when building or changing any request/contact/demo/pilot form or the Telegram notification.
---

# Leads → database → Telegram

Working reference from the first static site: `.claude/docs/reference/demo.php` (same rules, plain PHP). Port its behaviour to Laravel; don't copy it as-is.

## Flow
1. Visitor submits a form (demo, price, consultation, startup_pilot, contact). Every form posts to `POST /{locale}/leads` (named route `leads.store`).
2. `StoreLeadRequest` validates. Honeypot field `website` filled → return the normal success response but save nothing.
3. Rate limit: `RateLimiter` key per IP, **5 per hour**; over the limit → 429 with a translated message.
4. `CreateLead` action saves the lead with `status = new`, locale, `source_url` (previous URL), UTM params from session, `ip_hash = hash('sha256', ip . app.key)` (never store the raw IP).
5. Dispatch `SendLeadToTelegram` job (queued, `tries = 3`, `backoff = [10, 60, 300]`). On success set `telegram_sent_at`.
6. Respond: JSON `{ok:true}` for fetch requests, redirect back with a flash message otherwise. Show success or error in the current language.

## Validation
| Field | Rule |
|---|---|
| type | required, enum LeadType |
| name | required, string, 2–100 chars |
| phone | required, 9–15 digits after removing non-digits; store as typed and normalized `+998…` if it starts with 998 or 9 digits |
| company | nullable, ≤ 120 |
| email | nullable, email |
| stores_count | nullable, in `1, 2-5, 6-20, 20+` |
| message | nullable, ≤ 1500, control characters stripped |
| product_id / edition_id / vendor_id | nullable, must exist and be published; edition must belong to the product |

## Telegram
- Config in `config/services.php`:
  ```php
  'telegram' => [
      'bot_token' => env('TELEGRAM_BOT_TOKEN'),
      'chat_ids'  => array_filter(explode(',', (string) env('TELEGRAM_CHAT_IDS', ''))),
  ],
  ```
  Add both keys (empty) to `.env.example`. If either is empty, log a warning and skip sending; the lead stays saved.
- Send with `Http::asForm()->timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", [...])`, `parse_mode = HTML`, `disable_web_page_preview = true`. Escape every user value with `e()`.
- Never log the token or the full URL.
- Message (always in English or Uzbek for the team — ask the owner; default English):
  ```
  🆕 <b>Demo request</b> · soft.rsg.uz
  Product: <b>{product}</b> ({edition}) — {vendor}
  Name: {name}
  Phone: {phone}
  Company: {company or —}
  Stores: {stores or —}
  Language: {UZ|RU|EN}
  Message:
  {message}
  Page: {source_url}
  Admin: {link to lead in /admin}
  🕒 {d.m.Y H:i, Asia/Tashkent}
  ```

## Queue on hosting
- Local: `QUEUE_CONNECTION=database` with `composer run dev` (includes a worker) or `php artisan queue:work`.
- Shared hosting without a worker: schedule `queue:work --stop-when-empty` every minute via cron (`php artisan schedule:run`). Document it in the deploy guide.

## Tests (required)
- Valid lead saved + job dispatched (`Queue::fake()`).
- Honeypot: success response, nothing saved.
- Validation errors for name, phone, wrong edition/product pair, unpublished product.
- Rate limit: 6th request in an hour gets 429.
- Job: `Http::fake()` → correct URL, chat IDs, escaped HTML, `telegram_sent_at` set; Telegram error → exception so the job retries; missing config → no HTTP call.
