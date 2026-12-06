<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MediaController;

Route::inertia('/', 'welcome')->name('home');
Route::get('/media/{media}', [MediaController::class, 'show'])
    ->middleware('auth:sanctum')
    ->name('media.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
