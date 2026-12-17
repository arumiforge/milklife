<?php

declare(strict_types=1);

/*
 * Code rules for the app kernel and every module (design 3.1, 11).
 */

arch('every PHP class declares strict types')
    ->expect(['App', 'Modules'])
    ->toUseStrictTypes();

arch('no debugging calls are left in the code')
    ->expect(['dd', 'dump', 'ddd', 'ray', 'var_dump', 'print_r', 'var_export', 'die', 'exit'])
    ->not->toBeUsed();

arch('the kernel never depends on a module')
    ->expect('App')
    ->not->toUse('Modules');

arch('DTOs returned by contracts are final readonly classes')
    ->expect('Modules\*\Contracts\Data')
    ->toBeFinal()
    ->toBeReadonly();

arch('module contracts are interfaces')
    ->expect('Modules\*\Contracts')
    ->toBeInterfaces()
    ->ignoring('Modules\*\Contracts\Data');
