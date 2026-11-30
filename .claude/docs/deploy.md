# Deploy guide and go-live checklist: soft.rsg.uz

Written 2026-11-05 (Stage 8). Hosting: shared (owner, 2026-11-06). The provider and its panel are not known yet, so panel steps are general.

Commands were tried locally in production mode unless marked **not tried**. Nothing was tried on a real shared host. MySQL, Apache, HTTPS, gzip and a real Telegram send were not tried: see "First deploy checks".

## Ask the host before paying
The site needs all of these. A plain "PHP hosting" plan may not have them:
- [ ] SSH access. Without it `artisan` commands can't be run normally.
- [ ] The domain's document root can point to the `public/` folder.
- [ ] PHP 8.3 or newer on the web and on the command line, with the extensions from section 1.
- [ ] Cron every minute. If the minimum is 5 minutes, Telegram messages come up to 5 minutes late.
- [ ] Symlinks are allowed (`storage:link`).
- [ ] `gd` has WebP support.
- [ ] Free HTTPS certificate, for example Let's Encrypt.

## 1. What the server needs
- PHP 8.3 or newer, CLI and web on the same version.
- PHP extensions: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `curl`, `gd` with WebP support (product thumbnails), `intl` (vendor country names).
- MySQL (utf8mb4). Create an empty database and a user that has rights only to it.
- PHP limits: `upload_max_filesize = 12M`, `post_max_size = 14M`. The admin accepts logos up to 2 MB, product images up to 4 MB, PDF brochures up to 10 MB.
- Composer on the server, or upload `vendor/` built with `--no-dev`.
- Cron for background work. Without it, leads are saved but Telegram messages never go out.
- HTTPS certificate for `soft.rsg.uz`.

Node is not needed on the server: `public/build` is built locally and uploaded.

## 2. Files to upload
The project is not a git repository, so deploy by upload (SFTP). Put the project **outside** the public web folder, for example `~/rsg-soft`, so `.env` can't be reached from the web.

Build first, on the local machine:
```bash
npm run build
```

Upload everything **except**: `.env`, `node_modules/`, `tests/`, `.claude/`, `.osp/`, `vendor/` (if Composer runs on the server), `storage/logs/*`, `storage/framework/{cache,sessions,views}/*`, `storage/app/public/*` (on later deploys this would overwrite the live uploads), `public/hot`.

Do upload `public/build/`. The site does not render without it.

## 3. Web server (Apache)
`public/.htaccess` already handles routing, compression and browser cache. **Not tried on a host:**
- Point the domain's document root to `public/`, never to the project root (the root holds `.env`). If the panel can't do that, ask the host. Do not move `index.php` up or copy the project into the web root.
- Turn on "Force HTTPS" in the panel, so `http://` redirects to `https://`.
- Redirect `www.soft.rsg.uz` to `soft.rsg.uz` in the panel.
- Compression and cache work when the host has `mod_deflate` and `mod_expires`. Check the response headers once. Lighthouse shows 85 to 144 KB per page can be saved.
- `/sitemap.xml` is a route, not a file. Don't add a panel rule that serves `.xml` as static files.
- Set the PHP limits from section 1 in the panel.

## 4. `.env` on the server
Create it from `.env.example`. Don't copy the local one. Only keys that differ from the example are listed.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://soft.rsg.uz
# Fill in after: php artisan key:generate
APP_KEY=

# "*" or the proxy IPs, only when behind a proxy or Cloudflare. See the warning below.
TRUSTED_PROXIES=

LOG_STACK=daily
LOG_LEVEL=info

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database

TELEGRAM_BOT_TOKEN=
TELEGRAM_CHAT_IDS=
```

Warnings:
- **`APP_URL`** goes into the admin link in Telegram, into `og:image`, and into image URLs. A wrong value breaks all three.
- **`TRUSTED_PROXIES`**: if the site sits behind a proxy or Cloudflare and this is empty, all visitors look like one IP. The limit of 5 leads an hour then locks out everyone.
- **`APP_DEBUG=true`** on a live site shows secrets on error pages.
- **`APP_KEY`**: generate it once and keep it. Changing it logs everyone out, and existing `ip_hash` values stop matching.

## 5. First deploy
Run over SSH, in the project folder, in this order. If `php` is an older version there, use the full path from the host, such as `/opt/php84/bin/php`:
```bash
composer install --no-dev --optimize-autoloader --no-interaction
```
```bash
php artisan key:generate --force
```
```bash
php artisan migrate --force
```
```bash
php artisan db:seed --force
```
```bash
php artisan storage:link
```
```bash
php artisan db:seed --class=MoySkladSeeder --force
```
```bash
php artisan admin:create
```
```bash
php artisan optimize
```

- `MoySkladSeeder` needs `storage:link` done first. It adds the MoySklad product and images, and a repeat run changes nothing.
- `admin:create` asks for a name, email and password in the terminal. The password stays out of `.env`. Run it again to reset a password.
- `db:seed` creates the reference lists (categories, industries, integrations, hardware types, features). Demo products are not created: `DemoCatalogSeeder` refuses to run in production.
- Folders `storage/` and `bootstrap/cache/` must be writable by the web server.
- `storage:link` needs symlinks. If the host forbids them, images and logos will 404: ask the host before going further.
- Then log in at `/admin` and fill in **Contacts and details**. An empty field is hidden on the site.

**After `php artisan optimize`, a changed `.env` has no effect until you run `php artisan optimize` again.**

## 6. Cron: Telegram notifications
**Not tried** on a host. Add this in the panel's cron section, with your real path and PHP path. `--max-time=50` stops one run before the next one starts.
```cron
* * * * * cd /path/to/rsg-soft && php artisan queue:work --stop-when-empty --max-time=50 >> /dev/null 2>&1
```

The lead is saved and the visitor sees success even if cron isn't running. The project has no scheduled tasks, so `schedule:run` isn't needed.

A failed send retries after 10 s and after 60 s, three attempts in all. Then it lands in `failed_jobs`:
```bash
php artisan queue:failed
```
```bash
php artisan queue:retry all
```

## 7. Later deploys
Take a database backup first.
```bash
php artisan down
```
Upload the new files, then:
```bash
composer install --no-dev --optimize-autoloader --no-interaction
```
```bash
php artisan migrate --force
```
```bash
php artisan optimize
```
```bash
php artisan up
```

Don't run `php artisan db:seed` again on a live site: the reference seeders overwrite names edited in the admin.

To roll back: `php artisan down`, restore the previous files and the backup, run `php artisan optimize`, then `php artisan up`.

## 8. Backups
Nothing in the project does this, so set it up on the hosting:
- Database, daily. Leads exist only there and in Telegram.
- `storage/app/public`, daily. These are uploaded logos, images and brochures.
- `.env`, once, somewhere safe. Without `APP_KEY` it can't be recreated.

---

# Go-live checklist

## Blockers: the owner must supply these
Fill in at `/admin/settings`. An empty field is hidden on the site without any warning, so check each one:
- [ ] Phone
- [ ] Email
- [ ] Telegram
- [ ] Address in uz, ru, en
- [ ] Working hours in uz, ru, en
- [ ] Response time in uz, ru, en (success message after a lead)
- [ ] Company details in uz, ru, en

Not in the admin yet:
- [ ] Privacy policy text: fill at /admin/privacy (uz, ru, en and the "last updated" date). Until then the page is 404 and the consent checkbox has no policy link. Visitors must tick consent to send a lead, so this has to be real.

Also before launch:
- [ ] Real vendors and products in the admin. MoySklad is added with confirmed data only: fill in the rest once `texts-draft.md` is answered. No `[DEMO]` names.
- [ ] Permission to use vendor names, logos and images.
- [ ] Owner decisions under "Open questions" in `roadmap.md` that change public wording: hardware sales or "supply", hardware types, the industries in the hero, naming Frontol and Claude AI, startup statuses, Auto-ID packages, support and repair terms, pilot terms.
- [ ] A native speaker checks the uz and ru texts.
- [ ] A 1200×630 social image (link previews now show the square logo).

## First deploy checks: not tried before
- [ ] Migrations finish on real MySQL with no errors.
- [ ] Cyrillic search and name sorting work on MySQL, in the admin and the catalog.
- [ ] A product image upload creates a WebP thumbnail on the hosting's GD.
- [ ] A vendor's country name shows in uz, ru and en (`intl`).
- [ ] A test lead reaches every Telegram chat, with correct text and a working admin link.
- [ ] A lead from a phone on mobile data, then one from another network: the limit of 5 counts per visitor, not for everyone. Skip the second only if there is no proxy.
- [ ] `/storage/...` images open.

## Smoke test on https://soft.rsg.uz
- [ ] `http://` and `www.` redirect to `https://soft.rsg.uz`.
- [ ] `/` redirects to a locale. `/uz`, `/ru`, `/en` open.
- [ ] Each page opens in three languages: home, solutions, a product, vendors, compare, services, Auto-ID, startup, contact.
- [ ] `/sitemap.xml` opens, with `https://soft.rsg.uz` URLs. `/robots.txt` opens.
- [ ] `/.env` and `/storage/logs/` are not reachable.
- [ ] A wrong URL shows the 404 page without a stack trace.
- [ ] `/admin` needs a login. Admin works: create a product, upload an image, open a lead.
- [ ] Response headers show gzip or brotli for HTML and CSS.

## Browser checks
Passed on 2026-11-05 in an emulated 360 px browser, on SQLite with demo data. Repeat once on a real phone with real content:
- [ ] Phone at 360 px: header, mobile menu, filters, product page, contact form.
- [ ] Dark theme on the same pages.
- [ ] Compare: tick, remove, 4th-item limit, tray, reload.
- [ ] Lead form: errors, success state, double-tap on submit.

Not done yet:
- [ ] Lighthouse mobile on the live site, with gzip on.

## After launch
- [ ] Add the site and sitemap to Google Search Console and Yandex Webmaster.
- [ ] Confirm backups have run, and restore one once.
- [ ] Check `storage/logs` and `failed_jobs` the next day. Lines "Lead discarded by the honeypot." mean autofill may be eating real leads.
