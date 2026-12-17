<?php

declare(strict_types=1);

use Modules\Registration\Providers\RegistrationServiceProvider;
use Nwidart\Modules\Facades\Module;

it('is enabled and booted', function (): void {
    expect(Module::isEnabled('Registration'))->toBeTrue()
        ->and(app()->getProvider(RegistrationServiceProvider::class))->not->toBeNull();
});
