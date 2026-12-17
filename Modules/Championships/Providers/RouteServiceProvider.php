<?php

declare(strict_types=1);

namespace Modules\Championships\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class RouteServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! $this->app->routesAreCached()) {
            $this->app->booted(function (): void {
                Route::middleware('web')->group(module_path('Championships', 'routes/web.php'));
            });
        }
    }
}
