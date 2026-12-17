<?php

declare(strict_types=1);

use Modules\Content\Providers\ContentServiceProvider;
use Nwidart\Modules\Facades\Module;

it('is enabled and booted', function (): void {
    expect(Module::isEnabled('Content'))->toBeTrue()
        ->and(app()->getProvider(ContentServiceProvider::class))->not->toBeNull();
});
