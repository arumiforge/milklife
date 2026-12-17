<?php

declare(strict_types=1);

use Modules\Assistant\Providers\AssistantServiceProvider;
use Nwidart\Modules\Facades\Module;

it('is enabled and booted', function (): void {
    expect(Module::isEnabled('Assistant'))->toBeTrue()
        ->and(app()->getProvider(AssistantServiceProvider::class))->not->toBeNull();
});
