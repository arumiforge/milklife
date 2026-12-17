<?php

declare(strict_types=1);

namespace App\Core\Registries;

/**
 * A page in the settings area of a scope (platform, organizer, championship, series).
 */
final readonly class SettingsPage
{
    /**
     * @param  string  $scope  `platform`, `organizer`, `championship`, or `series`.
     * @param  string  $label  Indonesian text shown to users.
     */
    public function __construct(
        public string $key,
        public string $scope,
        public string $label,
        public string $route,
        public int $order = 100,
        public ?string $ability = null,
    ) {}
}
