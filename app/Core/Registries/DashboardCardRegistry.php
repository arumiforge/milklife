<?php

declare(strict_types=1);

namespace App\Core\Registries;

interface DashboardCardRegistry
{
    public function add(DashboardCard $card): void;

    /** @return list<DashboardCard> Cards of one dashboard, sorted by order. */
    public function cards(string $dashboard): array;
}
