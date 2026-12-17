<?php

declare(strict_types=1);

namespace Modules\Analytics\Providers;

use Illuminate\Support\ServiceProvider;
use Nwidart\Modules\Support\ModuleServiceProvider;

/**
 * Entry point of the Analytics module.
 *
 * Bind this module's contracts here and register its menu items, dashboard
 * cards, settings pages, and notification types into the Core registries
 * (app/Core/Registries), so no shared file has to change.
 */
final class AnalyticsServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Analytics';

    protected string $nameLower = 'analytics';

    /** @var list<class-string<ServiceProvider>> */
    protected array $providers = [
        RouteServiceProvider::class,
    ];
}
