<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\RateLimits\AiRateLimits;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\ServiceProvider;
use Spatie\LaravelTypeScriptTransformer\TypeScriptTransformerApplicationServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The TypeScript generator is a dev dependency (ADR-0016).
        if (class_exists(TypeScriptTransformerApplicationServiceProvider::class)) {
            $this->app->register(TypeScriptTransformerServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Dates never change in place: $date->addDay() returns a new instance (CONVENTIONS).
        Date::use(CarbonImmutable::class);

        AiRateLimits::register();
    }
}
