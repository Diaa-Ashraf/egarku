<?php

declare(strict_types=1);

use App\Http\Controllers\PublicUnitController;
use App\Http\Controllers\SpaController;
use Illuminate\Support\Facades\Route;

Route::get('/u/{shareSlug}', [PublicUnitController::class, 'show'])->name('public.unit.share');

Route::get('/reset-password/{token}', SpaController::class)->name('password.reset');

Route::get('/{any?}', SpaController::class)
    ->where('any', '^(?!admin|api|u/|storage|up).*$');
