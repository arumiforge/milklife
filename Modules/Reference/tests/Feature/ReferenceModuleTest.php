<?php

declare(strict_types=1);

use Modules\Reference\Providers\ReferenceServiceProvider;
use Nwidart\Modules\Facades\Module;

it('is enabled and booted', function (): void {
    expect(Module::isEnabled('Reference'))->toBeTrue()
        ->and(app()->getProvider(ReferenceServiceProvider::class))->not->toBeNull();
});
