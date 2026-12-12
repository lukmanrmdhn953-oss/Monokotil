<?php

namespace App\Providers;

use App\Services\Shipping\BiteshipShippingQuoteService;
use App\Services\Shipping\ShippingQuoteProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ShippingQuoteProvider::class, BiteshipShippingQuoteService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
