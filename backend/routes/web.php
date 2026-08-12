<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/wash-centers', [\App\Http\Controllers\WashCenterController::class, 'index'])->name('wash-centers.index');
    Route::post('/wash-centers', [\App\Http\Controllers\WashCenterController::class, 'store'])->name('wash-centers.store');
    Route::put('/wash-centers/{washCenter}', [\App\Http\Controllers\WashCenterController::class, 'update'])->name('wash-centers.update');
    Route::delete('/wash-centers/{washCenter}', [\App\Http\Controllers\WashCenterController::class, 'destroy'])->name('wash-centers.destroy');
});

require __DIR__.'/auth.php';
