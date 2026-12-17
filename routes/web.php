<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Platform home until the Content module takes over (F19-12).
Route::get('/', fn () => Inertia::render('Welcome'))->name('home');
