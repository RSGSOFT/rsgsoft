<?php

namespace Database\Seeders;

use App\Enums\BusinessSize;
use App\Enums\Deployment;
use App\Enums\EditionPriceDisplay;
use App\Enums\IntegrationType;
use App\Enums\LicenseType;
use App\Enums\Market;
use App\Enums\PartnerLevel;
use App\Enums\ProductPriceDisplay;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Edition;
use App\Models\HardwareType;
use App\Models\Industry;
use App\Models\Integration;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\CatalogCache;
use App\Services\ThumbnailGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Real MoySklad entry, with only what the owner's source text states (.claude/docs/content/moysklad/texts-draft.md).
 *
 * Run explicitly: php artisan db:seed --class=MoySkladSeeder
 *
 * Left empty until the owner confirms them: logo, country, websites, platforms, interface languages, prices.
 * Claims the source makes for Russia are left out too: fiscal register, online store CMS.
 * Added for the demo without a check (owner, 2026-11-06), to confirm before launch: market, partner level, main category,
 * the Corporate plan with its licence type and limits, 1C and banks.
 *
 * A repeat run only adds what is missing, so it can't overwrite what was edited in the admin.
 */
class MoySkladSeeder extends Seeder
{
    public const SLUG = 'moysklad';

    /**
     * @var array<string, array{uz: string, ru: string, en: string}>
     */
    private const IMAGES = [
        '5.jpg' => [
            'uz' => "Noutbukda MoySklad ko'rsatkichlar paneli va telefonda savdo nuqtalari ro'yxati",
            'ru' => 'Панель показателей МойСклад на ноутбуке и список точек продаж на телефоне',
            'en' => 'MoySklad dashboard on a laptop and shop list on a phone',
        ],
        '6.png' => [
            'uz' => "MoySklad ko'rsatkichlar paneli: sotuvlar, muddati o'tgan buyurtma va hisoblar",
            'ru' => 'Панель показателей МойСклад: продажи, просроченные заказы и счета',
            'en' => 'MoySklad dashboard: sales, overdue orders and invoices',
        ],
        '8.png' => [
            'uz' => 'MoySklad kassir ish joyi noutbukda va telefonda sotuv',
            'ru' => 'Рабочее место кассира МойСклад на ноутбуке и продажа на телефоне',
            'en' => 'MoySklad cashier workplace on a laptop and a sale on a phone',
        ],
        '9.png' => [
            'uz' => "MoySklad o'rnatilgan noutbuk, chek printeri va shtrix-kod skaneri",
            'ru' => 'Ноутбук с МойСклад, принтер чеков и сканер штрихкодов',
            'en' => 'Laptop with MoySklad, a receipt printer and a barcode scanner',
        ],
        '7.png' => [
            'uz' => "MoySklad mobil ilovalari: sotuv ekrani va mijoz buyurtmalari ro'yxati",
            'ru' => 'Мобильные приложения МойСклад: экран продажи и список заказов покупателей',
            'en' => 'MoySklad phone apps: a sale screen and a list of customer orders',
        ],
        '11.png' => [
            'uz' => "MoySklad'da mijoz buyurtmalari ro'yxati: holatlar va summalar",
            'ru' => 'Список заказов покупателей в МойСклад со статусами и суммами',
            'en' => 'MoySklad customer orders list with statuses and amounts',
        ],
        '10.png' => [
            'uz' => "MoySklad paneli: sotuv grafigi, muddati o'tganlar va balans",
            'ru' => 'Панель показателей МойСклад: график продаж, просрочки и баланс',
            'en' => 'MoySklad dashboard with sales chart, overdue items and balance',
        ],
        '12.png' => [
            'uz' => 'MoySklad rentabellik hisoboti: grafik va tovarlar jadvali',
            'ru' => 'Отчёт о прибыльности в МойСклад: график и таблица по товарам',
            'en' => 'MoySklad profitability report with a chart and a product table',
        ],
    ];

    public function run(ThumbnailGenerator $thumbnails, CatalogCache $catalogCache): void
    {
        $product = Product::withTrashed()->where('slug', self::SLUG)->first() ?? $this->createProduct($thumbnails);

        $this->addCorporatePlan($product);
        $this->addIntegrations($product);

        $catalogCache->invalidate();
    }

    private function createProduct(ThumbnailGenerator $thumbnails): Product
    {
        $this->call(CatalogSeeder::class);

        $vendor = Vendor::firstOrCreate(['slug' => self::SLUG], [
            'name' => 'MoySklad',
            'market' => Market::Global,
            'partner_level' => PartnerLevel::Reseller,
            'is_active' => true,
        ]);

        $product = Product::create([
            'vendor_id' => $vendor->id,
            'category_id' => Category::where('slug', 'erp')->value('id'),
            'name' => 'MoySklad',
            'slug' => self::SLUG,
            'tagline' => [
                'uz' => "Kichik va o'rta biznes uchun bulutli savdo boshqaruvi: sotuv, ombor, chakana savdo va CRM bitta tizimda.",
                'ru' => 'Облачный сервис управления торговлей для малого и среднего бизнеса: продажи, склад, розница и CRM.',
                'en' => 'Cloud trade management for small and medium business: sales, warehouse, retail and CRM in one system.',
            ],
            'description' => $this->description(),
            'deployment' => [Deployment::Cloud],
            'business_sizes' => [BusinessSize::Small, BusinessSize::Medium],
            'price_display' => ProductPriceDisplay::OnRequest,
            'status' => ProductStatus::Active,
            'meta_title' => [
                'uz' => 'MoySklad: bulutli savdo va ombor tizimi',
                'ru' => 'МойСклад: облачный учёт торговли и склада',
                'en' => 'MoySklad: cloud trade and warehouse system',
            ],
            'meta_description' => [
                'uz' => "MoySklad — sotuv, xarid, ombor, chakana savdo va CRM uchun bulutli tizim. RSG SOFT'dan demo yoki narx so'rang.",
                'ru' => 'МойСклад — облачная система для продаж, закупок, склада, розницы и CRM. Запросите демо или цену у RSG SOFT.',
                'en' => 'MoySklad is a cloud system for sales, purchasing, warehouse, retail and CRM. Ask RSG SOFT for a demo or a price.',
            ],
        ]);

        $product->industries()->sync(Industry::whereIn('slug', ['retail', 'distribution'])->pluck('id'));
        $product->hardwareTypes()->sync(HardwareType::where('slug', 'barcode-scanner')->pluck('id'));

        $sortOrder = 0;

        foreach (self::IMAGES as $file => $alt) {
            $path = "products/{$product->id}/moysklad-{$file}";
            $sortOrder += 10;

            Storage::disk('public')->put($path, file_get_contents(database_path("seeders/moysklad/images/{$file}")));
            $product->images()->create(['path' => $path, 'alt' => $alt, 'sort_order' => $sortOrder]);
            $thumbnails->forProductImage($path);
        }

        return $product;
    }

    private function addCorporatePlan(Product $product): void
    {
        Edition::firstOrCreate(['product_id' => $product->id, 'slug' => 'corporate'], [
            'name' => 'Corporate',
            'description' => [
                'uz' => "Bir nechta chakana savdo nuqtasi bo'lgan kompaniya uchun to'liq tarif.",
                'ru' => 'Полный тариф для компании с несколькими розничными точками.',
                'en' => 'The full plan for a company with several retail points.',
            ],
            'includes' => [
                'uz' => [
                    'Yuridik shaxslar soni cheklanmagan',
                    "5 GB ma'lumot (faqat foydalanuvchilar yuklagan rasm va fayllar hisoblanadi)",
                    "O'z bosma shakl shablonlari",
                    'Mijozlarni boshqarish uchun CRM',
                    'Foydalanuvchi huquqlarini nazorat qilish',
                    'Manzilli saqlash',
                ],
                'ru' => [
                    'Неограниченное ведение юрлиц',
                    '5 ГБ данных (учитываются только картинки и файлы, загружаемые пользователями)',
                    'Свои шаблоны печатных форм',
                    'CRM для управления клиентами',
                    'Контроль прав пользователей',
                    'Адресное хранение',
                ],
                'en' => [
                    'Unlimited legal entities',
                    '5 GB of data (only images and files uploaded by users count)',
                    'Your own print form templates',
                    'CRM for customer management',
                    'Control of user rights',
                    'Address storage',
                ],
            ],
            'license_type' => LicenseType::Subscription,
            'price_display' => EditionPriceDisplay::OnRequest,
            'limits' => ['users' => 10, 'stores' => 5, 'terminals' => null],
            'sort_order' => 10,
        ]);
    }

    private function addIntegrations(Product $product): void
    {
        $oneC = Integration::firstOrCreate(['slug' => '1c'], ['name' => '1C', 'type' => IntegrationType::Accounting]);
        $banks = Integration::firstOrCreate(['slug' => 'banks'], [
            'name' => 'Банки',
            'type' => IntegrationType::Bank,
        ]);

        $notes = [
            $oneC->id => [
                'uz' => '1C:Buxgalteriya, ikki tomonlama',
                'ru' => '1С:Бухгалтерия, двусторонняя',
                'en' => '1C:Accounting, two-way',
            ],
            $banks->id => [
                'uz' => 'Banklar bilan ikki tomonlama integratsiya',
                'ru' => 'Двусторонняя интеграция с банками',
                'en' => 'Two-way integration with banks',
            ],
        ];

        foreach ($notes as $integrationId => $note) {
            if (! $product->integrations()->whereKey($integrationId)->exists()) {
                $product->integrations()->attach($integrationId, ['note' => $note]);
            }
        }
    }

    /**
     * @return array{uz: string, ru: string, en: string}
     */
    private function description(): array
    {
        return [
            'uz' => <<<'TEXT'
                MoySklad — kichik va o'rta biznesda savdoni boshqarish uchun bulutli xizmat. Savdo, ombor hisobi va CRM bitta tizimda, onlayn ishlaydi.

                MoySklad yordamida buyurtmalarni qayta ishlash, sotuvlarni qayd etish, mijozlar bazasini yuritish, ombor qoldig'ini kuzatish, pul oqimini nazorat qilish, hisobot va hujjatlarni chop etish hamda savdo nuqtalari va bo'limlar tarmog'ini boshqarish mumkin.

                ## Asosiy modullar

                - Sotuv: mijoz buyurtmalari, sotuvlar, tovarni omborda zaxiraga qo'yish.
                - Xarid: yetkazib beruvchilarga buyurtmalar.
                - Ombor: ombor hisobi va tovar harakati.
                - Moliya: pul oqimi yo'nalishlari hisobi, hisobotlar.
                - CRM: mijozlar bazasi.
                - Chakana savdo va kassa: sotuvchi-kassir ish joyi. Shtrix-kod skanerini ulash mumkin.

                ## Nimada yordam beradi

                - Buyurtmalar, ombor va mijozlar alohida fayllarda emas, bir joyda.
                - Omborda nima borligi va buyurtma uchun nima zaxiraga qo'yilgani ko'rinadi.
                - Har bir xodim faqat o'ziga ruxsat berilgan ma'lumotlarni ko'radi.
                - Bir tizimdan bir nechta do'kon, ombor, filial yoki distribyutorni boshqarish mumkin.
                TEXT,
            'ru' => <<<'TEXT'
                МойСклад — облачный сервис управления торговлей для малого и среднего бизнеса. Торговля, складской учёт и CRM работают вместе, в одной системе и онлайн.

                В МойСклад можно обрабатывать заказы, регистрировать продажи, вести базу клиентов, следить за складом, контролировать деньги, печатать отчёты и документы, управлять сетью точек продаж и отделов.

                ## Основные модули

                - Продажи: заказы покупателей, продажи, резервирование товара на складе.
                - Закупки: заказы поставщикам.
                - Склад: складской учёт и движение товара.
                - Финансы: учёт направлений денежных средств, отчёты.
                - CRM: клиентская база.
                - Розница и касса: рабочее место продавца-кассира. Можно подключить сканер штрихкодов.

                ## С чем помогает

                - Заказы, склад и клиенты в одном месте, а не в разных файлах.
                - Видно, что есть на складе и что зарезервировано под заказ.
                - Каждый сотрудник видит только те данные, к которым у него есть доступ.
                - Можно управлять несколькими магазинами, складами, филиалами или дистрибьюторами из одной системы.
                TEXT,
            'en' => <<<'TEXT'
                MoySklad is a cloud service for managing trade in small and medium business. Trade, warehouse accounting and CRM work together in one system, online.

                With MoySklad you can process orders, record sales, keep a customer base, watch stock, track money, print reports and documents, and manage a network of points of sale and departments.

                ## Main modules

                - Sales: customer orders, sales, stock reservation.
                - Purchasing: purchase orders.
                - Warehouse: stock accounting and stock movement.
                - Finance: tracking of cash flow items, reports.
                - CRM: customer base.
                - Retail and POS: a cashier workplace for shops. You can connect a barcode scanner.

                ## What it helps with

                - Orders, stock and customers are in one place, not in separate files.
                - You see what is in stock and what is reserved for an order.
                - Each employee sees only the data they have access to.
                - You can manage many shops, warehouses, branches or distributors from one system.
                TEXT,
        ];
    }
}
