<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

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
        $ruteAdminGeneral = base_path('routes/admin_general.php');

        if (is_file($ruteAdminGeneral)) {
            Route::middleware('web')->group($ruteAdminGeneral);
        }
    }
}
