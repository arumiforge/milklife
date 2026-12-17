<?php

declare(strict_types=1);

namespace Modules\Accounts\Providers;

use Illuminate\Support\ServiceProvider;
use Nwidart\Modules\Support\ModuleServiceProvider;

/**
 * Entry point of the Accounts module.
 *
 * Bind this module's contracts here and register its menu items, dashboard
 * cards, settings pages, and notification types into the Core registries
 * (app/Core/Registries), so no shared file has to change.
 */
final class AccountsServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Accounts';

    protected string $nameLower = 'accounts';

    /** @var list<class-string<ServiceProvider>> */
    protected array $providers = [
        RouteServiceProvider::class,
    ];
}
