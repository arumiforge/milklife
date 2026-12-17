<?php

declare(strict_types=1);

namespace App\Core\Registries;

/**
 * A kind of notification a module can send. Users set channel preferences
 * per type (design 9).
 */
final readonly class NotificationType
{
    /**
     * @param  string  $label  Indonesian text shown in notification preferences.
     * @param  list<string>  $channels  Channels allowed: `in-app`, `email`, `whatsapp`, `push`.
     * @param  bool  $mandatory  Users cannot turn it off (for example payment notices).
     */
    public function __construct(
        public string $key,
        public string $module,
        public string $label,
        public array $channels,
        public bool $mandatory = false,
    ) {}
}
