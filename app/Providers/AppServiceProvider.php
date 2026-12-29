<?php

namespace App\Providers;

use App\Models\ReceivedPaymentMethod;
use App\Models\Setting;
use App\Support\AdminNavigation;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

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
        Route::model('payment_method', ReceivedPaymentMethod::class);

        View::composer('*', function ($view): void {
            $view->with('siteName', $this->resolveSiteName());
        });

        View::composer('layouts.admin', function ($view): void {
            $view->with('adminNavigation', AdminNavigation::groups());
            $view->with('adminSection', AdminNavigation::currentSection());
        });
    }

    /**
     * Use the saved site name when the settings table is available.
     */
    protected function resolveSiteName(): string
    {
        try {
            if (! Schema::hasTable('settings')) {
                return (string) config('app.name');
            }

            return Setting::getValue('site_name', (string) config('app.name')) ?? (string) config('app.name');
        } catch (Throwable) {
            return (string) config('app.name');
        }
    }
}
