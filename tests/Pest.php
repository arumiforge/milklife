<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
 * Feature tests (app and every module) boot Laravel and run in a transaction
 * on PostgreSQL (lintasan_uji). Unit and arch tests do not touch the database.
 */
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', '../Modules/*/tests/Feature');

pest()->extend(TestCase::class)->in('Unit', '../Modules/*/tests/Unit');
