<?php

use App\Http\Controllers\AdminSessionController;
use App\Http\Controllers\ParticipantController;
use App\Http\Controllers\SecretSantaAdminController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', [ParticipantController::class, 'home'])
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])
    ->name('home');
Route::get('/participar', [ParticipantController::class, 'registration'])->name('participants.register');
Route::post('/participar', [ParticipantController::class, 'store'])->middleware('throttle:12,1,registration')->name('participants.store');
Route::get('/meu-token', [ParticipantController::class, 'token'])->name('participants.token');
Route::get('/consultar', [ParticipantController::class, 'consultation'])->name('participants.consult');
Route::post('/consultar', [ParticipantController::class, 'reveal'])->middleware('throttle:reveal-token')->name('participants.reveal');

Route::prefix('admin')->group(function (): void {
    Route::get('/entrar', [AdminSessionController::class, 'create'])->name('login');
    Route::post('/entrar', [AdminSessionController::class, 'store'])->middleware('throttle:6,1,admin-login')->name('admin.login');

    Route::middleware(['auth', 'can:manage-secret-santa'])->group(function (): void {
        Route::get('/', [SecretSantaAdminController::class, 'index'])->name('admin.dashboard');
        Route::delete('/participantes/{participant}', [SecretSantaAdminController::class, 'destroy'])->name('admin.participants.destroy');
        Route::post('/sortear', [SecretSantaAdminController::class, 'draw'])->name('admin.draw');
        Route::post('/entregas/{participant}', [SecretSantaAdminController::class, 'deliver'])->name('admin.deliver');
        Route::post('/sair', [AdminSessionController::class, 'destroy'])->name('admin.logout');
    });
});
