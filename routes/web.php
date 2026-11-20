<?php

use App\Http\Controllers\PublicUnitController;
use Illuminate\Support\Facades\Route;

Route::get('/u/{shareSlug}', [PublicUnitController::class, 'show'])->name('public.unit.share');

Route::get('/{any?}', function () {
    return view('app');
})->where('any', '^(?!admin|api|u/|storage|up).*$');
