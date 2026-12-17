<?php

declare(strict_types=1);

namespace App\Core\Modules;

use Nwidart\Modules\Support\ModuleServiceProvider as NwidartModuleServiceProvider;

/**
 * Base of every module's entry provider.
 *
 * Pages are Inertia React with one Blade root view (resources/views/app.blade.php),
 * so most modules have no resources/views folder. nwidart registers that folder
 * anyway, and `php artisan view:cache` (part of `optimize`) then fails on the
 * missing directory. A module's view namespace is registered only once the folder
 * exists, for example when it adds Blade mail or PDF templates.
 */
abstract class ModuleServiceProvider extends NwidartModuleServiceProvider
{
    #[\Override]
    protected function registerViews(): void
    {
        $viewsPath = module_path($this->name, config()->string('modules.paths.generator.views.path'));

        if (is_dir($viewsPath)) {
            parent::registerViews();
        }
    }
}
