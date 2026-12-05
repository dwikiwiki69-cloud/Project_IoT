<?php

namespace App\Providers;

use App\Models\Setting;
use Filament\Support\Facades\FilamentTimezone;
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
        FilamentTimezone::set(
            fn (): string => (string) Setting::get('display_timezone', 'Asia/Jakarta'),
        );
    }
}
