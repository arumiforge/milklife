<?php

declare(strict_types=1);

use Modules\Performance\Providers\PerformanceServiceProvider;
use Nwidart\Modules\Facades\Module;

it('is enabled and booted', function (): void {
    expect(Module::isEnabled('Performance'))->toBeTrue()
        ->and(app()->getProvider(PerformanceServiceProvider::class))->not->toBeNull();
});
