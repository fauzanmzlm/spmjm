<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ModulController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/masuk', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/modul/statistik/{kod}', [ModulController::class, 'statistik'])->name('modul.statistik.tunjuk');
    Route::get('/modul/senarai-cuti-sakit/{id}', [ModulController::class, 'cuti'])->name('modul.cuti.tunjuk');
    Route::get('/modul/senarai-meninggal-dunia/{id}', [ModulController::class, 'meninggal'])->name('modul.meninggal.tunjuk');
    Route::get('/modul/{slug}', [ModulController::class, 'tunjuk'])->name('modul.tunjuk');
    Route::post('/keluar', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
