<?php

use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'cuenta.activa', 'correo.vigente'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('settings/profile/foto', [ProfileController::class, 'subirFoto'])->name('profile.photo.store');
    Route::delete('settings/profile/foto', [ProfileController::class, 'quitarFoto'])->middleware('admin')->name('profile.photo.destroy');
    Route::post('perfil/ediciones', [ProfileController::class, 'solicitarEdicion'])
        ->middleware(['cuenta.activa', 'cuenta.aprobada', 'estudiante'])
        ->name('profile.ediciones.store');
});

Route::middleware(['auth', 'cuenta.activa', 'correo.vigente', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');
});
