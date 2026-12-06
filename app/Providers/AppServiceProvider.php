<?php

namespace App\Providers;

use App\Models\HotelSetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        try {
            if (Schema::hasTable('hotel_settings')) {
                View::share('hotelSetting', HotelSetting::current());
            }
        } catch (Throwable) {
            // Skip before database or table is ready
        }
    }
}