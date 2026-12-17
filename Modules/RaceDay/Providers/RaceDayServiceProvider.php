<?php

declare(strict_types=1);

namespace Modules\RaceDay\Providers;

use App\Core\Modules\ModuleServiceProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Entry point of the RaceDay module.
 *
 * Bind this module's contracts here and register its menu items, dashboard
 * cards, settings pages, and notification types into the Core registries
 * (app/Core/Registries), so no shared file has to change.
 */
final class RaceDayServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'RaceDay';

    protected string $nameLower = 'race-day';

    /** @var list<class-string<ServiceProvider>> */
    protected array $providers = [
        RouteServiceProvider::class,
    ];
}
