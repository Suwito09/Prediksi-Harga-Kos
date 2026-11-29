<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KosController;
use App\Http\Controllers\PredictionController;
use Illuminate\Support\Facades\Route;

// Publik: dashboard perbandingan harga aktual vs prediksi.
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/kos/{kos}', [HomeController::class, 'show'])->name('kos.show');

// Prediksi harga (boleh tamu; riwayat hanya tersimpan bila login).
Route::get('/prediksi', [PredictionController::class, 'form'])->name('prediksi.form');
Route::post('/prediksi', [PredictionController::class, 'predict'])->middleware('throttle:20,1')->name('prediksi.predict');

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Verifikasi email (mail driver log — link muncul di storage/logs/laravel.log).
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [AuthController::class, 'showVerifyNotice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verify'])->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])->middleware('throttle:3,1')->name('verification.send');
});

// Semua fitur di bawah ini butuh email terverifikasi.
Route::middleware(['auth', 'verified'])->group(function () {
    // Pencari (semua role login boleh memakai fitur pencari).
    Route::get('/favorit', [FavoriteController::class, 'index'])->name('favorit.index');
    Route::post('/favorit/{kos}', [FavoriteController::class, 'toggle'])->name('favorit.toggle');
    Route::get('/riwayat-prediksi', [PredictionController::class, 'history'])->name('prediksi.history');

    // Pemilik kos & admin: CRUD kos.
    Route::middleware('role:pemilik,admin')->group(function () {
        Route::get('/kelola-kos', [KosController::class, 'index'])->name('kos.manage');
        Route::get('/kelola-kos/tambah', [KosController::class, 'create'])->name('kos.create');
        Route::post('/kelola-kos', [KosController::class, 'store'])->name('kos.store');
        Route::get('/kelola-kos/{kos}/edit', [KosController::class, 'edit'])->name('kos.edit');
        Route::put('/kelola-kos/{kos}', [KosController::class, 'update'])->name('kos.update');
        Route::delete('/kelola-kos/{kos}', [KosController::class, 'destroy'])->name('kos.destroy');
    });

    // Admin.
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::post('/retrain', [AdminController::class, 'retrain'])->name('retrain');
        Route::get('/kos', [AdminController::class, 'kos'])->name('kos');
        Route::get('/audit', [AdminController::class, 'auditLogs'])->name('audit');
    });
});
