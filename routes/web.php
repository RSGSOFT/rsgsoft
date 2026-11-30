<?php

use App\Enums\Locale;
use App\Http\Controllers\Admin\LogoutController;
use App\Http\Controllers\AutoIdController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SolutionController;
use App\Http\Controllers\VendorController;
use App\Http\Middleware\CaptureUtm;
use App\Http\Middleware\EnsureLeadRateLimit;
use App\Http\Middleware\SetLocale;
use App\Livewire\Admin\Categories\CategoryEdit;
use App\Livewire\Admin\Categories\CategoryIndex;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\FeatureGroups\FeatureGroupEdit;
use App\Livewire\Admin\FeatureGroups\FeatureGroupIndex;
use App\Livewire\Admin\HardwareTypes\HardwareTypeEdit;
use App\Livewire\Admin\HardwareTypes\HardwareTypeIndex;
use App\Livewire\Admin\Industries\IndustryEdit;
use App\Livewire\Admin\Industries\IndustryIndex;
use App\Livewire\Admin\Integrations\IntegrationEdit;
use App\Livewire\Admin\Integrations\IntegrationIndex;
use App\Livewire\Admin\Leads\LeadEdit;
use App\Livewire\Admin\Leads\LeadIndex;
use App\Livewire\Admin\Login;
use App\Livewire\Admin\Products\ProductEdit;
use App\Livewire\Admin\Products\ProductIndex;
use App\Livewire\Admin\Settings\PrivacyPolicyEdit;
use App\Livewire\Admin\Settings\SettingsEdit;
use App\Livewire\Admin\Vendors\VendorEdit;
use App\Livewire\Admin\Vendors\VendorIndex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    // Symfony returns the first entry when nothing matches, so the default goes first.
    $supported = array_values(array_unique([Locale::default()->value, ...Locale::values()]));
    $locale = $request->getPreferredLanguage($supported);

    return redirect()->route('home', ['locale' => $locale]);
})->name('root');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::prefix('{locale}')
    ->where(['locale' => Locale::routePattern()])
    ->middleware([SetLocale::class, CaptureUtm::class])
    ->group(function () {
        Route::get('/solutions', [SolutionController::class, 'index'])->name('solutions.index');
        Route::get('/solutions/{category:slug}', [SolutionController::class, 'category'])->name('solutions.category');

        Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');
        Route::get('/go/{slug}', [ProductController::class, 'go'])->name('products.go');

        Route::get('/vendors', [VendorController::class, 'index'])->name('vendors.index');
        Route::get('/vendors/{slug}', [VendorController::class, 'show'])->name('vendors.show');

        Route::get('/compare', [CompareController::class, 'show'])->name('compare');

        Route::get('/search', [SearchController::class, 'show'])->name('search');

        Route::get('/contact', [ContactController::class, 'show'])->name('contact');
        Route::post('/leads', [LeadController::class, 'store'])
            ->middleware(EnsureLeadRateLimit::class)
            ->name('leads.store');

        Route::get('/privacy', [PrivacyController::class, 'show'])->name('privacy');

        Route::get('/', [HomeController::class, 'show'])->name('home');

        Route::view('/services', 'pages.services')->name('services');
        Route::get('/auto-id', [AutoIdController::class, 'show'])->name('auto-id');
        Route::view('/startup', 'pages.startup')->name('startup');

        if (app()->environment('local')) {
            Route::view('/ui', 'pages.ui-preview')->name('ui.preview');
        }
    });

/*
 * Admin panel. No locale prefix: the interface language comes from Accept-Language (SetAdminLocale).
 * 'admin' is not a valid {locale} value, so these never clash with the public routes.
 */
Route::prefix('admin')
    ->name('admin.')
    ->middleware('admin.locale')
    ->group(function () {
        Route::livewire('/login', Login::class)->name('login');
        Route::post('/logout', LogoutController::class)->name('logout');

        Route::middleware('admin')->group(function () {
            Route::livewire('/', Dashboard::class)->name('dashboard');
            Route::livewire('/settings', SettingsEdit::class)->name('settings.index');
            Route::livewire('/privacy', PrivacyPolicyEdit::class)->name('privacy.index');

            // Catalog reference screens. Admin URLs use ids: slugs are editable, ids are stable.
            Route::livewire('/vendors', VendorIndex::class)->name('vendors.index');
            Route::livewire('/vendors/create', VendorEdit::class)->name('vendors.create');
            Route::livewire('/vendors/{vendor}/edit', VendorEdit::class)->name('vendors.edit');

            Route::livewire('/categories', CategoryIndex::class)->name('categories.index');
            Route::livewire('/categories/create', CategoryEdit::class)->name('categories.create');
            Route::livewire('/categories/{category}/edit', CategoryEdit::class)->name('categories.edit');

            Route::livewire('/products', ProductIndex::class)->name('products.index');
            Route::livewire('/products/create', ProductEdit::class)->name('products.create');
            Route::livewire('/products/{product}/edit', ProductEdit::class)->name('products.edit');

            Route::livewire('/industries', IndustryIndex::class)->name('industries.index');
            Route::livewire('/industries/create', IndustryEdit::class)->name('industries.create');
            Route::livewire('/industries/{industry}/edit', IndustryEdit::class)->name('industries.edit');

            Route::livewire('/integrations', IntegrationIndex::class)->name('integrations.index');
            Route::livewire('/integrations/create', IntegrationEdit::class)->name('integrations.create');
            Route::livewire('/integrations/{integration}/edit', IntegrationEdit::class)->name('integrations.edit');

            Route::livewire('/hardware-types', HardwareTypeIndex::class)->name('hardware-types.index');
            Route::livewire('/hardware-types/create', HardwareTypeEdit::class)->name('hardware-types.create');
            Route::livewire('/hardware-types/{hardwareType}/edit', HardwareTypeEdit::class)->name('hardware-types.edit');

            Route::livewire('/feature-groups', FeatureGroupIndex::class)->name('feature-groups.index');
            Route::livewire('/feature-groups/create', FeatureGroupEdit::class)->name('feature-groups.create');
            Route::livewire('/feature-groups/{featureGroup}/edit', FeatureGroupEdit::class)->name('feature-groups.edit');

            // Leads come only from the public site: no create or delete screens.
            Route::livewire('/leads', LeadIndex::class)->name('leads.index');
            Route::livewire('/leads/{lead}/edit', LeadEdit::class)->name('leads.edit');
        });
    });
