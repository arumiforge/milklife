<?php

declare(strict_types=1);

namespace App\Core\Registries;

/**
 * A card on a dashboard. The module's Inertia component renders it with the
 * props its provider returns.
 */
final readonly class DashboardCard
{
    /**
     * @param  string  $dashboard  `platform-admin`, `organizer`, or `holder`.
     * @param  string  $component  Inertia component, for example `Registration::Cards/Entries`.
     * @param  class-string  $provider  Class that builds the card props for the current context.
     */
    public function __construct(
        public string $key,
        public string $dashboard,
        public string $component,
        public string $provider,
        public int $order = 100,
        public ?string $ability = null,
    ) {}
}
