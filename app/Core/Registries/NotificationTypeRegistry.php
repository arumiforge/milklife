<?php

declare(strict_types=1);

namespace App\Core\Registries;

interface NotificationTypeRegistry
{
    public function add(NotificationType $type): void;

    public function find(string $key): ?NotificationType;

    /** @return list<NotificationType> */
    public function all(): array;
}
