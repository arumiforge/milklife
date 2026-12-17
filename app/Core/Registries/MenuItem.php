<?php

declare(strict_types=1);

namespace App\Core\Registries;

/**
 * One entry in a navigation menu, registered by a module provider.
 */
final readonly class MenuItem
{
    /**
     * @param  string  $area  Menu it belongs to: `platform-admin`, `organizer`, `holder`, or `public`.
     * @param  string  $label  Indonesian text shown to users.
     * @param  string|null  $ability  Gate ability the user needs to see the item.
     */
    public function __construct(
        public string $key,
        public string $area,
        public string $label,
        public string $route,
        public ?string $icon = null,
        public int $order = 100,
        public ?string $ability = null,
    ) {}
}
