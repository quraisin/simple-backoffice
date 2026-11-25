<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\AdminManagementController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});
Route::middleware(['auth', 'active.admin'])->group(function () {
    Route::view('/dashboard', 'dashboard')
        ->middleware('permission:dashboard.access')
        ->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::prefix('admin-management')->name('admin-management.')->middleware('role:super-admin')->group(function () {
        Route::get('/', [AdminManagementController::class, 'index'])->name('index');
        Route::get('/create', [AdminManagementController::class, 'create'])->name('create');
        Route::get('/audit', [AdminManagementController::class, 'auditIndex'])->name('audit');
        Route::post('/', [AdminManagementController::class, 'store'])->name('store');
        Route::get('/{user}', [AdminManagementController::class, 'show'])->name('show');
        Route::get('/{user}/edit', [AdminManagementController::class, 'edit'])->name('edit');
        Route::put('/{user}', [AdminManagementController::class, 'update'])->name('update');
        Route::patch('/{user}/status', [AdminManagementController::class, 'status'])->name('status');
        Route::post('/{user}/verify', [AdminManagementController::class, 'verify'])->name('verify');
        Route::put('/{user}/password', [AdminManagementController::class, 'resetPassword'])->name('password.update');
        Route::delete('/{user}/destroy', [AdminManagementController::class, 'destroy'])->name('destroy');
    });

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
