<?php

use App\Modules\Agreements\Http\Controllers\AgreementController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::post('agreements', [AgreementController::class, 'store'])
        ->name('agreements.store');
});

require __DIR__.'/settings.php';
