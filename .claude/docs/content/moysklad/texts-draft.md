# MoySklad (МойСклад) — catalog texts, DRAFT for owner review

Status: draft. Not seeded. Nothing here is final until the owner approves it.
Source of all facts: `moysklad-about.ru.txt` (owner-supplied). Where the source does not say, the field is a `[PLACEHOLDER: …]`.

This file is also the **reference template** for every future solution card and product page. Each field has:
- **How to write it**: one-line guideline (purpose, limit, tone, what to avoid).
- **MoySklad value**: the draft for this product.

The blank template for the next product is at the end (section 6).

## Legend
- `[PLACEHOLDER: …]` — fact unknown, owner must supply.
- `FLAG-UZ` — claim exists in the source but may not apply in Uzbekistan. Needs confirmation before publishing.
- `UZ-CHECK` — Uzbek text needs a native-speaker check (all Uzbek text in this file).
- Uzbek is Latin script. All three languages are written from the Russian source, not word by word.

## General rules for all product texts
- Use only facts from the vendor source or the owner. No "best", "№1", "leading".
- Do not carry over country-specific law or tax claims (for example Russian 54-ФЗ). Keep neutral wording or leave out, and flag.
- Plain, direct, short sentences. Name things as a shop owner would: stock, price, receipt, barcode scanner.
- Product and vendor names are not translated (one value).
- Prices only from the owner. Default: "Price on request".

---

## 1. Vendor fields (table `vendors`)

| Column | How to write it | MoySklad value |
|---|---|---|
| `name` | Official maker name, not translated, as the maker writes it. | `[PLACEHOLDER: vendor legal/brand name]` (the source names only the product, not the company) |
| `slug` | Lowercase ASCII, unique, stable after publishing. | Suggestion: `moysklad` (confirm it is the vendor name, not only the product) |
| `logo` | Path on the `public` disk. Only a logo we have permission to use. | `[PLACEHOLDER: vendor logo file and permission to use it]` |
| `country` | ISO-3166 alpha-2 code of the maker's home country. | `[PLACEHOLDER: country code]` (do not assume; the source implies a Russian-market product but does not state the vendor country) |
| `market` | `local` or `global`. Decided by the owner, never guessed. | `[PLACEHOLDER: local | global]` |
| `partner_level` | `own_product`, `certified_partner`, `reseller`, `referral`. Owner decision only. | `[PLACEHOLDER: partner level]` (task brief says RSG SOFT resells it, but the exact level is not confirmed) |
| `website_url` | Official site, full https URL. | `[PLACEHOLDER: vendor website URL]` |
| `description` (uz/ru/en) | 1–3 sentences on who the vendor is. Facts only: no years, client counts or awards unless supplied. | See below |
| `is_active` | Show vendor publicly. | `true` only after the owner approves; keep `false` until vendor fields above are filled |
| `sort_order` | Display order. | `[PLACEHOLDER: order]` (default 0) |

**Vendor `description`** — the source has no text about the company, so only a neutral, product-based line is possible:

- en: `[PLACEHOLDER: vendor description. Source has none.]` Neutral fallback if the owner wants one: "Maker of MoySklad, a cloud service for managing trade in small and medium business."
- ru: `[PLACEHOLDER: описание вендора. В источнике нет.]` Нейтральный вариант: «Разработчик МойСклад — облачного сервиса управления торговлей для малого и среднего бизнеса.»
- uz (UZ-CHECK): `[PLACEHOLDER: ishlab chiqaruvchi tavsifi. Manbada yo'q.]` Neutral variant: "Kichik va o'rta biznesda savdoni boshqarish uchun bulutli xizmat — MoySklad ishlab chiqaruvchisi."

---

## 2. Product fields (table `products`)

### 2.1 `name`
- How to write it: product name as the maker writes it, not translated, no marketing words.
- MoySklad value: `MoySklad`. Open question: show in Latin ("MoySklad") or Cyrillic ("МойСклад") on all three languages? Only one value is stored. Ru text below uses «МойСклад» in prose.

### 2.2 `slug`
- How to write it: lowercase ASCII, unique, stable after publishing, no language words.
- MoySklad value: `moysklad` (URL: `/{locale}/products/moysklad`).

### 2.3 `tagline` (translatable, **≤ 120 characters** each)
- How to write it: one sentence, what the product is and for whom. No hype. No country law. Counted in characters including spaces.
- MoySklad value:
  - en: Cloud trade management for small and medium business: sales, warehouse, retail and CRM in one system.
  - ru: Облачный сервис управления торговлей для малого и среднего бизнеса: продажи, склад, розница и CRM.
  - uz (UZ-CHECK): Kichik va o'rta biznes uchun bulutli savdo boshqaruvi: sotuv, ombor, chakana savdo va CRM bitta tizimda.
- Character counts (checked by script): en = 101, ru = 98, uz = 104 (limit 120).

### 2.4 `description` (translatable, rich text)
- How to write it: a short intro (2 sentences, used on cards and as the base of the meta description), then a longer body with: what it does, key modules, problems it solves, who it suits. 120–250 words in total. Short sentences. Facts from the vendor source only.
- Mapping: store intro + body in one rich-text field per language. The intro is the first paragraph.

**Short description (intro paragraph)**

- en: MoySklad is a cloud service for managing trade in small and medium business. Trade, warehouse accounting and CRM work together in one system, online.
- ru: МойСклад — облачный сервис управления торговлей для малого и среднего бизнеса. Торговля, складской учёт и CRM работают вместе, в одной системе и онлайн.
- uz (UZ-CHECK): MoySklad — kichik va o'rta biznesda savdoni boshqarish uchun bulutli xizmat. Savdo, ombor hisobi va CRM bitta tizimda, onlayn ishlaydi.

**Long description (body)**

- en:
  With MoySklad you can process orders, record sales, keep a customer base, watch stock, track money, print reports and documents, and manage a network of points of sale and departments.

  Main modules:
  - Sales: customer orders, sales, stock reservation.
  - Purchasing: purchase orders.
  - Warehouse: stock accounting and stock movement.
  - Finance: tracking of cash flow items, reports.
  - CRM: customer base (included in the full "corporate" plan, see section 3).
  - Retail and POS: a cashier workplace for shops. You can connect a barcode scanner and a fiscal register (FLAG-UZ).

  What it helps with:
  - Orders, stock and customers are in one place, not in separate files.
  - You see what is in stock and what is reserved for an order.
  - Each employee sees only the data they have access to.
  - You can manage many shops, warehouses, branches or distributors from one system.

  Who it is for: small and medium business. The source also mentions retail, online store pick-up points and distributors. No other industry is named. See section 2.8.

- ru:
  В МойСклад можно обрабатывать заказы, регистрировать продажи, вести базу клиентов, следить за складом, контролировать деньги, печатать отчёты и документы, управлять сетью точек продаж и отделов.

  Основные модули:
  - Продажи: заказы покупателей, продажи, резервирование товара на складе.
  - Закупки: заказы поставщикам.
  - Склад: складской учёт и движение товара.
  - Финансы: учёт направлений денежных средств, отчёты.
  - CRM: клиентская база (входит в полный «корпоративный» тариф, см. раздел 3).
  - Розница и касса: рабочее место продавца-кассира. Можно подключить сканер штрихкодов и фискальный регистратор (FLAG-UZ).

  С чем помогает:
  - Заказы, склад и клиенты в одном месте, а не в разных файлах.
  - Видно, что есть на складе и что зарезервировано под заказ.
  - Каждый сотрудник видит только те данные, к которым у него есть доступ.
  - Можно управлять несколькими магазинами, складами, филиалами или дистрибьюторами из одной системы.

  Для кого: малый и средний бизнес. В источнике также упомянуты розница, пункты выдачи интернет-магазина и дистрибьюторы. Других отраслей источник не называет. См. раздел 2.8.

- uz (UZ-CHECK):
  MoySklad yordamida buyurtmalarni qayta ishlash, sotuvlarni qayd etish, mijozlar bazasini yuritish, ombor qoldig'ini kuzatish, pul oqimini nazorat qilish, hisobot va hujjatlarni chop etish hamda savdo nuqtalari va bo'limlar tarmog'ini boshqarish mumkin.

  Asosiy modullar:
  - Sotuv: mijoz buyurtmalari, sotuvlar, tovarni omborda zaxiraga qo'yish.
  - Xarid: yetkazib beruvchilarga buyurtmalar.
  - Ombor: ombor hisobi va tovar harakati.
  - Moliya: pul oqimi yo'nalishlari hisobi, hisobotlar.
  - CRM: mijozlar bazasi (to'liq "korporativ" tarifga kiradi, 3-bo'limga qarang).
  - Chakana savdo va kassa: sotuvchi-kassir ish joyi. Shtrix-kod skaneri va fiskal registratorni ulash mumkin (FLAG-UZ).

  Nimada yordam beradi:
  - Buyurtmalar, ombor va mijozlar alohida fayllarda emas, bir joyda.
  - Omborda nima borligi va buyurtma uchun nima zaxiraga qo'yilgani ko'rinadi.
  - Har bir xodim faqat o'ziga ruxsat berilgan ma'lumotlarni ko'radi.
  - Bir tizimdan bir nechta do'kon, ombor, filial yoki distribyutorni boshqarish mumkin.

  Kimlar uchun: kichik va o'rta biznes. Manbada chakana savdo, onlayn-do'kon buyurtmalarini berish punktlari va distribyutorlar ham tilga olingan. Boshqa tarmoqlar nomlanmagan. 2.8-bo'limga qarang.

### 2.5 Key features list
- How to write it: 6–10 bullets, each one short line (≤ 100 characters), one capability each, start with a noun or verb, no law or country claims. Used for the product page and later mapped to `features` / `feature_product` (values `yes`/`partial`/`addon`/`no`; leave unknown rows empty).
- MoySklad value (each line comes from one source bullet):

| # | en | ru | uz (UZ-CHECK) | Flag |
|---|---|---|---|---|
| 1 | Cashier workplace; connect a barcode scanner and a fiscal register | Рабочее место продавца-кассира; подключение сканера штрихкодов и фискального регистратора | Sotuvchi-kassir ish joyi; shtrix-kod skaneri va fiskal registratorni ulash | FLAG-UZ: fiscal register. Source adds "full 54-ФЗ support"; NOT carried over. Confirm which fiscal devices work in Uzbekistan. |
| 2 | Order handling (sales and purchase) with stock reservation and barcode scanner support | Обработка заказов (продажа и закупка), резервирование товара и работа со сканерами штрихкодов | Buyurtmalarni qayta ishlash (sotuv va xarid), tovarni zaxiralash, skanerlar bilan ishlash | |
| 3 | Online store integration (popular CMS): exchange of orders and stock | Интеграция с интернет-магазинами на популярных CMS: обмен заказами и остатками | Mashhur CMS asosidagi onlayn-do'konlar bilan integratsiya: buyurtma va qoldiqlar almashinuvi | Confirm which CMS are available in UZ |
| 4 | Order pick-up point for an online store | Пункт выдачи заказов интернет-магазина | Onlayn-do'kon buyurtmalarini berish punkti | |
| 5 | Stock movement tracking and printing of documents | Учёт движения товара и печать документов | Tovar harakati hisobi va hujjatlarni chop etish | FLAG-UZ: source says "primary documents under Russian law". Reduced to neutral wording. Confirm which document forms exist for UZ. |
| 6 | Tracking of cash flow items | Учёт направлений денежных средств | Pul oqimi yo'nalishlari hisobi | |
| 7 | Analytical reports | Аналитические отчёты | Tahliliy hisobotlar | |
| 8 | Access rights for employees | Права доступа сотрудников к данным | Xodimlarning ma'lumotlarga kirish huquqlari | |
| 9 | Management of remote points of sale, warehouses, branches and distributors | Управление удалёнными точками продаж, складами, филиалами и дистрибьюторами | Uzoq savdo nuqtalari, omborlar, filiallar va distribyutorlarni boshqarish | |
| 10 | Two-way integration with banks and 1C:Accounting | Двусторонняя интеграция с банками и 1С:Бухгалтерией | Banklar va 1C:Buxgalteriya bilan ikki tomonlama integratsiya | FLAG-UZ: confirm availability in UZ (which banks, which 1C version) |

Note: "Production" is visible in the screenshots' menu, but the source text does not mention it, so it is not claimed.

### 2.6 `category_id` (main category)
- How to write it: choose one seeded category slug that matches what the vendor says the product is, not what we hope to sell.
- MoySklad suggestion: `erp` (ERP systems), because the source describes trade, warehouse, finance and CRM in one system. Alternatives from the same seeded list: `pos` (retail), `wms`, `crm`. The source never says "ERP", so this is an owner decision. See open question 6.

### 2.7 Filters (columns) — unknowns marked
- How to write it: use only enum values; leave empty if unknown.

| Column | MoySklad value |
|---|---|
| `deployment` | `cloud` (source: "облачный сервис"). Confirm: `on_premise` / `hybrid` not stated, so not added. |
| `platforms` | `[PLACEHOLDER: platforms]`. Source does not list platforms. Screenshots show a browser view plus phone apps, but that is not text from the source: confirm `web`, `android`, `ios`. |
| `business_sizes` | `small`, `medium` (source: "малый и средний бизнес") |
| `ui_languages` | `[PLACEHOLDER: interface languages]` (source does not say; do NOT assume `uz`) |
| `price_display` | `on_request` |
| `price_from`, `currency`, `price_period` | empty (no price given) |
| `status` | `draft` until the owner approves; then `active` or `coming_soon` |
| `is_featured` | `[PLACEHOLDER: owner decision]` (default false) |
| `video_url`, `brochure` | `[PLACEHOLDER: none supplied]` |
| `website_url` | `[PLACEHOLDER: product page URL at vendor]` |
| `published_at` | empty until approval |

### 2.8 Industries (from seeded `industries`)
- How to write it: tag only industries the source names or clearly implies. Do not stretch.
- MoySklad suggestion:
  - `retail` — source: "автоматизировать розницу", retail points, online-store pick-up.
  - `distribution` — source: "дистрибьюторов".
  - `warehouse-logistics` — only as a weak match (warehouse accounting). Optional; owner to decide.
  - Not tagged (no support in source): supermarkets, pharmacy, HoReCa, manufacturing, services.
- Industry segments the owner's checklist expects: the source does not name any. Only retail, online store and distributors can be stated. `[PLACEHOLDER: other industry segments, if the vendor confirms them]`.

### 2.9 Integrations (from seeded `integrations`)
- How to write it: link to a seeded integration only when the name is certain. New ones are added by the owner in admin, with `type` and a short note.
- MoySklad suggestion:
  - Seeded `1c` (type accounting). Note (uz/ru/en): "1C:Accounting, two-way" / «1С:Бухгалтерия, двусторонняя» / "1C:Buxgalteriya, ikki tomonlama". FLAG-UZ: confirm availability in UZ.
  - NOT seeded, needs to be created by the owner: "Banks" (type `bank`), note "Two-way integration with banks". FLAG-UZ: confirm which banks. `[PLACEHOLDER: bank names]`.
  - NOT seeded: "Online store CMS" (type `other`; no generic type fits exactly), note "Exchange of orders and stock". `[PLACEHOLDER: CMS names]`.
  - Fiscal: no named fiscal integration. `[PLACEHOLDER: fiscal system for UZ]` (do not write the Russian 54-ФЗ).

### 2.10 Compatible hardware (from seeded `hardware_types`)
- How to write it: list only hardware types the source names. Models only with a confirmed list.
- MoySklad suggestion:
  - `barcode-scanner` — source: "сканер штрих-кодов".
  - Fiscal register: the source names it, but there is no seeded hardware type. Owner to decide whether to add "Fiscal register" as a type or leave it in the text. FLAG-UZ.
  - `receipt-printer`: the source text does not name it. Only the illustration (image 9) shows one. Do not tag until confirmed.

### 2.11 SEO fields (translatable, nullable)
- How to write it: `meta_title` ≤ 60 characters, `meta_description` ≤ 155 characters. Product name first, then what it is. No hype, no price.
- MoySklad value:

| Field | Text | Chars |
|---|---|---|
| `meta_title` en | MoySklad: cloud trade and warehouse system | 42 |
| `meta_title` ru | МойСклад: облачный учёт торговли и склада | 41 |
| `meta_title` uz | MoySklad: bulutli savdo va ombor tizimi | 39 |
| `meta_description` en | MoySklad is a cloud system for sales, purchasing, warehouse, retail and CRM. Ask RSG SOFT for a demo or a price. | 112 |
| `meta_description` ru | МойСклад — облачная система для продаж, закупок, склада, розницы и CRM. Запросите демо или цену у RSG SOFT. | 107 |
| `meta_description` uz | MoySklad — sotuv, xarid, ombor, chakana savdo va CRM uchun bulutli tizim. RSG SOFT'dan demo yoki narx so'rang. | 110 |

(The RSG SOFT suffix is not repeated in titles to keep within 60 characters; add it in the layout if it fits.)

---

## 3. Edition / tariff block (table `editions`)

- How to write it: one block per plan. `name` = plan name as the vendor writes it. `includes` = short lines, one fact each. Prices come from the owner only; default "on request". Do not invent tariffs the source does not list.

### Tariff facts from source — CONFIRM CURRENT before publishing
The source describes only one plan, the "full (corporate)" plan. These numbers may be outdated.

| Fact in source | Maps to |
|---|---|
| 10 users | `limits.users = 10` |
| unlimited legal entities | `includes` line only (no column) |
| 5 GB of data (only images and files uploaded by users count) | `includes` line only |
| custom print form templates | `includes` line |
| CRM for customer management | `includes` line |
| user rights control | `includes` line |
| address storage (адресное хранение) | `includes` line |
| 5 retail points | `limits.stores = 5` |
| terminals | `limits.terminals = null` (not stated) |

### Edition draft
| Column | Value |
|---|---|
| `name` | `Corporate` (source: "полный (корпоративный) тариф"). Name is not translated. Confirm the vendor's current plan name. |
| `slug` | `corporate` |
| `license_type` | `[PLACEHOLDER: subscription | perpetual | free]` (source does not say) |
| `price_display` | `on_request` |
| `price`, `currency`, `price_period` | empty / `[PLACEHOLDER: price, only if the owner gives one]` |
| `limits` | `{"users": 10, "stores": 5, "terminals": null}` |
| `is_recommended` | `[PLACEHOLDER: owner decision]` (default false) |
| `sort_order` | 10 |
| Other plans (start, standard, etc.) | `[PLACEHOLDER: edition list]`. The source has only the corporate plan. |

`description`:
- en: The full plan for a company with several retail points. Price on request.
- ru: Полный тариф для компании с несколькими розничными точками. Цена по запросу.
- uz (UZ-CHECK): Bir nechta chakana savdo nuqtasi bo'lgan kompaniya uchun to'liq tarif. Narx so'rov bo'yicha.

`includes` (one line each):
- en:
  - 10 users
  - Unlimited legal entities
  - 5 GB of data (only images and files uploaded by users count)
  - Your own print form templates
  - CRM for customer management
  - Control of user rights
  - Address storage
  - 5 retail points
- ru:
  - 10 пользователей
  - Неограниченное ведение юрлиц
  - 5 ГБ данных (учитываются только картинки и файлы, загружаемые пользователями)
  - Свои шаблоны печатных форм
  - CRM для управления клиентами
  - Контроль прав пользователей
  - Адресное хранение
  - 5 розничных точек
- uz (UZ-CHECK):
  - 10 foydalanuvchi
  - Yuridik shaxslar soni cheklanmagan
  - 5 GB ma'lumot (faqat foydalanuvchilar yuklagan rasm va fayllar hisoblanadi)
  - O'z bosma shakl shablonlari
  - Mijozlarni boshqarish uchun CRM
  - Foydalanuvchi huquqlarini nazorat qilish
  - Manzilli saqlash
  - 5 ta chakana savdo nuqtasi

Note: "address storage" (адресное хранение) means storing stock by exact place on the warehouse. Owner to confirm the Uzbek and English wording. Price text on the site: "Price on request" / "Narx so'rov bo'yicha" / "Цена по запросу" (from the price formatter).

---

## 4. Images (table `product_images`: `path`, `alt` translatable, `sort_order`)

- How to write it: alt text = what the picture shows, in one short sentence, ≤ 125 characters, no "image of". Do not describe unverifiable claims. Screenshots show a Russian interface and rubles. Owner confirms this is acceptable for the Uzbek site (see open question 11).
- Files in `.claude/docs/content/moysklad/images/`. Only 5–12 are approved. Images 1–4 are not used.

| # | File | What it shows | alt en | alt ru | alt uz (UZ-CHECK) |
|---|---|---|---|---|---|
| 5 (**suggested main image**) | `5.jpg` | Laptop with the dashboard and a phone with the points-of-sale list, on a dark background | MoySklad dashboard on a laptop and shop list on a phone | Панель показателей МойСклад на ноутбуке и список точек продаж на телефоне | Noutbukda MoySklad ko'rsatkichlar paneli va telefonda savdo nuqtalari ro'yxati |
| 6 | `6.png` | Laptop with dashboard: sales, overdue orders and invoices | MoySklad dashboard: sales, overdue orders and invoices | Панель показателей МойСклад: продажи, просроченные заказы и счета | MoySklad ko'rsatkichlar paneli: sotuvlar, muddati o'tgan buyurtma va hisoblar |
| 7 | `7.png` | Two phones: a sale screen with a product list and a customer orders list | MoySklad phone apps: a sale screen and a list of customer orders | Мобильные приложения МойСклад: экран продажи и список заказов покупателей | MoySklad mobil ilovalari: sotuv ekrani va mijoz buyurtmalari ro'yxati |
| 8 | `8.png` | Laptop with the cashier screen and a phone with a sale screen | MoySklad cashier workplace on a laptop and a sale on a phone | Рабочее место кассира МойСклад на ноутбуке и продажа на телефоне | MoySklad kassir ish joyi noutbukda va telefonda sotuv |
| 9 | `9.png` | Illustration: laptop with the MoySklad logo, receipt printer, barcode scanner | Laptop with MoySklad, a receipt printer and a barcode scanner | Ноутбук с МойСклад, принтер чеков и сканер штрихкодов | MoySklad o'rnatilgan noutbuk, chek printeri va shtrix-kod skaneri |
| 10 | `10.png` | Full-screen dashboard: sales chart, overdue orders and invoices, balance | MoySklad dashboard with sales chart, overdue items and balance | Панель показателей МойСклад: график продаж, просрочки и баланс | MoySklad paneli: sotuv grafigi, muddati o'tganlar va balans |
| 11 | `11.png` | Customer orders list with statuses, amounts, paid and shipped columns | MoySklad customer orders list with statuses and amounts | Список заказов покупателей в МойСклад со статусами и суммами | MoySklad'da mijoz buyurtmalari ro'yxati: holatlar va summalar |
| 12 | `12.png` | Profitability report: chart with period comparison and a table by product | MoySklad profitability report with a chart and a product table | Отчёт о прибыльности в МойСклад: график и таблица по товарам | MoySklad rentabellik hisoboti: grafik va tovarlar jadvali |

Suggested `sort_order`: 5 → 10, 6 → 20, 8 → 30, 9 → 40, 7 → 50, 11 → 60, 10 → 70, 12 → 80. Main image: **5.jpg** (shows desktop and mobile together, so one picture covers "cloud, on any device"). Alternative: 9.png if the owner prefers a neutral illustration without Russian text.

Notes:
- Image 9 shows a receipt printer. The source text does not name one, so it is only decorative and does not claim support.
- Images 5–8 and 10–12 contain Russian interface text, rubles and sample Russian company names (e.g. "ООО"). They are vendor demo screens. Confirm the owner has the right to use them.

---

## 5. Open questions for the owner

1. Vendor name: what is the official vendor/company name, and does it equal "MoySklad"? Provide the logo file and permission to use it.
2. Vendor country (ISO code) and market (`local` or `global`).
3. Partner level of RSG SOFT with this vendor (`own_product`, `certified_partner`, `reseller`, `referral`). Can we state it publicly?
4. Vendor website URL and the product page URL.
5. Product name display: "MoySklad" (Latin) or "МойСклад" (Cyrillic) as the single stored name?
6. Main category: `erp` (draft), `pos`, `wms` or `crm`?
7. Deployment: cloud is confirmed by the source ("облачный сервис"). Is there an on-premise or hybrid option?
8. Platforms (`web`, `android`, `ios`, `windows`...) and interface languages. Is there an Uzbek interface?
9. FLAG-UZ — fiscal register: which fiscal devices and which fiscal system work in Uzbekistan? The source says "full 54-ФЗ support" (Russian law). It was left out. Should we add a neutral line, or nothing?
10. FLAG-UZ — "movement of goods under the laws of the RF" and "primary documents": which document forms exist for Uzbekistan? Draft says only "printing of documents".
11. FLAG-UZ — 1C:Accounting and bank integrations: confirm they are available in Uzbekistan. Which banks? Which 1C configuration? Are the screenshots (Russian interface, rubles) acceptable for the Uzbek site?
12. Online-store integration: which CMS work in Uzbekistan? (Source says "popular CMS", no names.)
13. Industries: the source names only retail, online store and distributors. Do you want to add others (supermarkets, pharmacy, HoReCa...) with vendor confirmation?
14. Edition list: the source has only the corporate plan. Are there other plans (cheaper, standard)? Confirm the corporate facts are current: 10 users, unlimited legal entities, 5 GB, 5 retail points, own print templates, CRM, user rights, address storage.
15. Price: "on request" for all plans, or will you provide prices? Which currency and period?
16. License type of the plan (`subscription`, `perpetual`, `free`).
17. Hardware: should "Fiscal register" be added to hardware types? Is receipt printer support confirmed?
18. Feature comparison: which compare rows (`feature_product`) may we mark `yes` from the source? Draft suggests none until you confirm. Unknown stays "—".
19. Do you have a brochure PDF, video, or a vendor-supplied Uzbek text?
20. Uzbek and English texts: who does the native-speaker check for Uzbek (especially "address storage", "legal entities", "cash flow items")?
21. Image rights: confirm we may use the vendor's screenshots and logo.

---

## 6. Blank template for the next product (copy this)

```
# [PRODUCT NAME] — catalog texts, DRAFT for owner review
Source: [file name of owner/vendor text]. Rule: only facts from the source. Unknown = [PLACEHOLDER: …].
Flags: FLAG-UZ (country-specific claim, confirm for Uzbekistan), UZ-CHECK (Uzbek needs native-speaker check).

## 1. Vendor (vendors)
- name (not translated; maker's official name):
- slug (lowercase ASCII, stable):
- logo (permission to use):
- country (ISO alpha-2):
- market (local | global; owner decides):
- partner_level (own_product | certified_partner | reseller | referral; owner decides):
- website_url:
- description uz/ru/en (1-3 sentences, facts only, no years/clients/awards unless supplied):
- is_active (false until fields are complete):
- sort_order:

## 2. Product (products)
- name (not translated):
- slug (lowercase ASCII, stable):
- tagline uz/ru/en (<= 120 chars, one sentence: what and for whom, no hype):
    - en:   (chars: )
    - ru:   (chars: )
    - uz:   (chars: )
- description uz/ru/en: short intro (2 sentences) + body: what it does, key modules (sales, purchasing, warehouse, finance, CRM, retail/POS, only those in the source), problems solved, who it suits. 120-250 words.
- key features (6-10 lines, <= 100 chars each, one capability each, in 3 languages, flag country-specific ones):
- category (one seeded slug that matches what the vendor says the product is):
- deployment (cloud | on_premise | hybrid):
- platforms (windows | macos | linux | android | ios | web):
- business_sizes (micro | small | medium | enterprise):
- ui_languages:
- industries (seeded slugs; only those named or clearly implied by the source):
- integrations (seeded slug or new with type + note; flag availability in UZ):
- hardware types (only those named in the source):
- price_display (on_request | from_price | hidden), price_from, currency, price_period:
- status (draft until approved), is_featured, video_url, brochure, website_url, published_at:
- meta_title uz/ru/en (<= 60 chars; name first; no hype, no price):
- meta_description uz/ru/en (<= 155 chars):

## 3. Editions (editions), one block each
- name (not translated):
- slug:
- license_type (subscription | perpetual | free):
- price_display (on_request | from_price | exact), price, currency, price_period:
- limits {users, stores, terminals} (ints or null):
- description uz/ru/en (1 sentence):
- includes uz/ru/en (short lines, one fact each):
- is_recommended, sort_order:
- Tariff facts from source (confirm current):

## 4. Images (product_images)
- For each approved file: file name, one-line description, alt uz/ru/en (<= 125 chars, what is shown), sort_order. Mark one main image.
- Check: language of the interface in screenshots, currency, rights to use.

## 5. Open questions for the owner (numbered)
1.
```
