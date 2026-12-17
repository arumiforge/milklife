<?php

declare(strict_types=1);

namespace Modules\Schools\Providers;

use Illuminate\Support\ServiceProvider;
use Nwidart\Modules\Support\ModuleServiceProvider;

/**
 * Entry point of the Schools module.
 *
 * Bind this module's contracts here and register its menu items, dashboard
 * cards, settings pages, and notification types into the Core registries
 * (app/Core/Registries), so no shared file has to change.
 */
final class SchoolsServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Schools';

    protected string $nameLower = 'schools';

    /** @var list<class-string<ServiceProvider>> */
    protected array $providers = [
        RouteServiceProvider::class,
    ];
}
