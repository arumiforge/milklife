<?php

declare(strict_types=1);

use Modules\Schools\Providers\SchoolsServiceProvider;
use Nwidart\Modules\Facades\Module;

it('is enabled and booted', function (): void {
    expect(Module::isEnabled('Schools'))->toBeTrue()
        ->and(app()->getProvider(SchoolsServiceProvider::class))->not->toBeNull();
});
