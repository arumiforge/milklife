<?php

declare(strict_types=1);

use Modules\Championships\Providers\ChampionshipsServiceProvider;
use Nwidart\Modules\Facades\Module;

it('is enabled and booted', function (): void {
    expect(Module::isEnabled('Championships'))->toBeTrue()
        ->and(app()->getProvider(ChampionshipsServiceProvider::class))->not->toBeNull();
});
