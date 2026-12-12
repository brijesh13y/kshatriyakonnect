<?php

namespace YourVendor\RazorpayRoute;

use Illuminate\Support\ServiceProvider;
use YourVendor\RazorpayRoute\Console\InstallCommand;
use YourVendor\RazorpayRoute\Services\RazorpayClient;

class RazorpayRouteServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/razorpay-route.php', 'razorpay-route');
        $this->app->singleton(RazorpayClient::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'razorpay-route');

        $this->publishes([
            __DIR__.'/../config/razorpay-route.php' => config_path('razorpay-route.php'),
        ], 'razorpay-route-config');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/razorpay-route'),
        ], 'razorpay-route-views');

        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class]);
        }
    }
}