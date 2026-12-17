<?php

declare(strict_types=1);

use Modules\Accounts\Providers\AccountsServiceProvider;
use Nwidart\Modules\Facades\Module;

it('is enabled and booted', function (): void {
    expect(Module::isEnabled('Accounts'))->toBeTrue()
        ->and(app()->getProvider(AccountsServiceProvider::class))->not->toBeNull();
});
