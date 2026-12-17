<?php

declare(strict_types=1);

namespace Modules\Payments\Providers;

use App\Core\Modules\ModuleServiceProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Entry point of the Payments module.
 *
 * Bind this module's contracts here and register its menu items, dashboard
 * cards, settings pages, and notification types into the Core registries
 * (app/Core/Registries), so no shared file has to change.
 */
final class PaymentsServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Payments';

    protected string $nameLower = 'payments';

    /** @var list<class-string<ServiceProvider>> */
    protected array $providers = [
        RouteServiceProvider::class,
    ];
}
