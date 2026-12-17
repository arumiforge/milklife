<?php

declare(strict_types=1);

use Illuminate\View\FileViewFinder;

/*
 * `php artisan view:cache` (and so `optimize`) scans every registered view path and
 * fails on one that does not exist. Modules register theirs only when the folder is there.
 */

it('registers only view paths that exist', function (): void {
    $finder = app('view')->getFinder();
    assert($finder instanceof FileViewFinder);

    $paths = [...$finder->getPaths(), ...array_merge(...array_values($finder->getHints()))];

    expect($paths)->not->toBeEmpty()
        ->each(fn ($path) => $path->toBeDirectory());
});
