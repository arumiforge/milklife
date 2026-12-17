<?php

declare(strict_types=1);

use Modules\Clubs\Providers\ClubsServiceProvider;
use Nwidart\Modules\Facades\Module;

it('is enabled and booted', function (): void {
    expect(Module::isEnabled('Clubs'))->toBeTrue()
        ->and(app()->getProvider(ClubsServiceProvider::class))->not->toBeNull();
});
