<?php

namespace App\Providers;

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\SetAdminLocale;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Trusted proxies are set here rather than in bootstrap/app.php: see the note there.
        $trustedProxies = config('app.trusted_proxies');

        if (is_string($trustedProxies) && trim($trustedProxies) !== '') {
            TrustProxies::at(trim($trustedProxies));
        }

        // Re-run admin access and locale on every Livewire update request from an admin page.
        Livewire::addPersistentMiddleware([
            EnsureUserIsAdmin::class,
            SetAdminLocale::class,
        ]);
    }
}
