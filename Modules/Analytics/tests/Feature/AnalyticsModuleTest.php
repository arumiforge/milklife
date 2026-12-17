<?php

declare(strict_types=1);

use Modules\Analytics\Providers\AnalyticsServiceProvider;
use Nwidart\Modules\Facades\Module;

it('is enabled and booted', function (): void {
    expect(Module::isEnabled('Analytics'))->toBeTrue()
        ->and(app()->getProvider(AnalyticsServiceProvider::class))->not->toBeNull();
});
