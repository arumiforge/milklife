<?php

declare(strict_types=1);

use Modules\Display\Providers\DisplayServiceProvider;
use Nwidart\Modules\Facades\Module;

it('is enabled and booted', function (): void {
    expect(Module::isEnabled('Display'))->toBeTrue()
        ->and(app()->getProvider(DisplayServiceProvider::class))->not->toBeNull();
});
