<?php

declare(strict_types=1);

use Modules\Payments\Providers\PaymentsServiceProvider;
use Nwidart\Modules\Facades\Module;

it('is enabled and booted', function (): void {
    expect(Module::isEnabled('Payments'))->toBeTrue()
        ->and(app()->getProvider(PaymentsServiceProvider::class))->not->toBeNull();
});
