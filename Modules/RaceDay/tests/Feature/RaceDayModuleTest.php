<?php

declare(strict_types=1);

use Modules\RaceDay\Providers\RaceDayServiceProvider;
use Nwidart\Modules\Facades\Module;

it('is enabled and booted', function (): void {
    expect(Module::isEnabled('RaceDay'))->toBeTrue()
        ->and(app()->getProvider(RaceDayServiceProvider::class))->not->toBeNull();
});
