<?php

namespace App\Providers;

use App\Services\GoogleSheetsService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(GoogleSheetsService::class, function () {
            return new GoogleSheetsService(
                credentialsPath: base_path(env('GOOGLE_SHEETS_CREDENTIALS'))
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
