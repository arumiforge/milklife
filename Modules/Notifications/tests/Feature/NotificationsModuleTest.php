<?php

declare(strict_types=1);

use Modules\Notifications\Providers\NotificationsServiceProvider;
use Nwidart\Modules\Facades\Module;

it('is enabled and booted', function (): void {
    expect(Module::isEnabled('Notifications'))->toBeTrue()
        ->and(app()->getProvider(NotificationsServiceProvider::class))->not->toBeNull();
});
