<?php

namespace App\Providers;

use App\Models\Dish;
use App\Observers\DishObserver;
use App\Services\AiAssistant;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AiAssistant::class, function () {
            return new AiAssistant(
                baseUrl: config('services.ai.url'),
                token: config('services.ai.token'),
                timeout: (int) config('services.ai.timeout'),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Dish::observe(DishObserver::class);
    }
}
