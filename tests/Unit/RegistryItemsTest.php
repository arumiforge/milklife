<?php

declare(strict_types=1);

use App\Core\Registries\MenuItem;

it('keeps menu item defaults', function (): void {
    $item = new MenuItem(key: 'athletes', area: 'holder', label: 'Atlet', route: 'athletes.index');

    expect($item->order)->toBe(100)
        ->and($item->icon)->toBeNull()
        ->and($item->ability)->toBeNull();
});
