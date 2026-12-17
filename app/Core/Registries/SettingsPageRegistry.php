<?php

declare(strict_types=1);

namespace App\Core\Registries;

interface SettingsPageRegistry
{
    public function add(SettingsPage $page): void;

    /** @return list<SettingsPage> Pages of one scope, sorted by order. */
    public function pages(string $scope): array;
}
