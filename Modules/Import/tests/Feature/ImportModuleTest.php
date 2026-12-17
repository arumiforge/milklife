<?php

declare(strict_types=1);

use Modules\Import\Providers\ImportServiceProvider;
use Nwidart\Modules\Facades\Module;

it('is enabled and booted', function (): void {
    expect(Module::isEnabled('Import'))->toBeTrue()
        ->and(app()->getProvider(ImportServiceProvider::class))->not->toBeNull();
});
