<?php

use App\Http\Controllers\PublicUnitController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin');
});

Route::get('/u/{shareSlug}', [PublicUnitController::class, 'show'])->name('public.unit.share');
