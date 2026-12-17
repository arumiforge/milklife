<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia;

it('renders the welcome page through Inertia', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('Welcome'));
});

it('reports health', function (): void {
    $this->get('/up')->assertOk();
});
