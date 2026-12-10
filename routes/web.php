<?php

use App\Http\Controllers\ListingController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
    Route::get('listings', [ListingController::class, 'index'])->name('listings.index');
});

require __DIR__.'/settings.php';
