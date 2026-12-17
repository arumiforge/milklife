<?php

declare(strict_types=1);

use Modules\Athletes\Providers\AthletesServiceProvider;
use Nwidart\Modules\Facades\Module;

it('is enabled and booted', function (): void {
    expect(Module::isEnabled('Athletes'))->toBeTrue()
        ->and(app()->getProvider(AthletesServiceProvider::class))->not->toBeNull();
});
