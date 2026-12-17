<?php

declare(strict_types=1);
use App\Core\Modules\ModuleServiceProvider;

/*
 * A module talks to another module only through its Contracts (interfaces and
 * read DTOs) and Events. Models, controllers, and everything else stay private
 * to the module that owns them (design 3.2, contracts item 1).
 */

/** @return list<string> */
function moduleNames(): array
{
    $names = array_keys(json_decode((string) file_get_contents(__DIR__.'/../../modules_statuses.json'), true, flags: JSON_THROW_ON_ERROR));
    sort($names);

    return array_map(strval(...), $names);
}

it('lists all 17 modules as enabled', function (): void {
    $statuses = json_decode((string) file_get_contents(__DIR__.'/../../modules_statuses.json'), true, flags: JSON_THROW_ON_ERROR);

    expect($statuses)->toHaveCount(17)->each->toBeTrue();
});

foreach (moduleNames() as $module) {
    foreach (moduleNames() as $other) {
        if ($module === $other) {
            continue;
        }

        arch("{$module} uses only the contracts and events of {$other}")
            ->expect("Modules\\{$module}")
            ->not->toUse([
                "Modules\\{$other}\\Models",
                "Modules\\{$other}\\Http",
                "Modules\\{$other}\\Providers",
                "Modules\\{$other}\\Database",
                "Modules\\{$other}\\Actions",
                "Modules\\{$other}\\Services",
                "Modules\\{$other}\\Repositories",
                "Modules\\{$other}\\Jobs",
                "Modules\\{$other}\\Listeners",
                "Modules\\{$other}\\Policies",
            ]);
    }
}

it('has a module.json priority for every module', function (): void {
    foreach (moduleNames() as $module) {
        $json = json_decode((string) file_get_contents(dirname(__DIR__, 2)."/Modules/{$module}/module.json"), true, flags: JSON_THROW_ON_ERROR);

        expect($json)->toBeArray()->toHaveKey('priority')->toHaveKey('providers');
    }
});

foreach (moduleNames() as $module) {
    arch("{$module} boots through the core module provider")
        ->expect("Modules\\{$module}\\Providers\\{$module}ServiceProvider")
        ->toExtend(ModuleServiceProvider::class);
}
