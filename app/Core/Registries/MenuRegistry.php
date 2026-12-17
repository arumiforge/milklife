<?php

declare(strict_types=1);

namespace App\Core\Registries;

/**
 * Menus are assembled from the items modules register at boot, so adding a
 * module never edits a shared menu file (design 3.2 item 5).
 *
 * Implementations are filled once at boot and only read afterwards, which
 * keeps them safe under Octane.
 */
interface MenuRegistry
{
    public function add(MenuItem $item): void;

    /** @return list<MenuItem> Items of one area, sorted by order. */
    public function items(string $area): array;
}
