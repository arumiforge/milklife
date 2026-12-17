<?php

declare(strict_types=1);

use Modules\Results\Providers\ResultsServiceProvider;
use Nwidart\Modules\Facades\Module;

it('is enabled and booted', function (): void {
    expect(Module::isEnabled('Results'))->toBeTrue()
        ->and(app()->getProvider(ResultsServiceProvider::class))->not->toBeNull();
});
