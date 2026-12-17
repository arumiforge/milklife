<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;

/*
 * Octane keeps the application in memory between requests, so request state
 * must not live in static properties or `static $x` caches (design 3.1).
 * Constants, enums, and static methods without stored state are fine.
 */

it('has no static properties or static variables in app and modules', function (): void {
    $files = Finder::create()->files()->name('*.php')
        ->in([dirname(__DIR__, 2).'/app', dirname(__DIR__, 2).'/Modules'])
        ->notPath('#(^|/)tests/#');

    $offenders = [];

    foreach ($files as $file) {
        $tokens = PhpToken::tokenize($file->getContents());
        $count = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            if (! $tokens[$i]->is(T_STATIC)) {
                continue;
            }

            // Look at the next meaningful tokens: a variable (optionally after a type) means stored state.
            for ($j = $i + 1; $j < $count; $j++) {
                $token = $tokens[$j];

                if ($token->isIgnorable() || $token->is([T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_ARRAY, '?', '|', '&', T_READONLY])) {
                    continue;
                }

                if ($token->is(T_VARIABLE)) {
                    $offenders[] = $file->getRelativePathname().':'.$token->line;
                }

                break;
            }
        }
    }

    expect($offenders)->toBe([], 'Static state found: '.implode(', ', $offenders));
});
