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
    Route::get('/modul/maklumat-jururawat/baharu', [ModulController::class, 'jururawatBaharu'])->name('modul.jururawat.baharu');
    Route::get('/modul/maklumat-jururawat/{id}/kemas-kini', [ModulController::class, 'jururawatKemaskini'])->name('modul.jururawat.kemaskini');
    Route::get('/modul/maklumat-jururawat/{id}/apc/{apc}', [ModulController::class, 'jururawatApc'])->name('modul.jururawat.apc');
    Route::get('/modul/maklumat-jururawat/{id}', [ModulController::class, 'jururawat'])->name('modul.jururawat.tunjuk');
    Route::get('/modul/senarai-cuti-sakit/{id}', [ModulController::class, 'cuti'])->name('modul.cuti.tunjuk');
    Route::get('/modul/senarai-meninggal-dunia/{id}', [ModulController::class, 'meninggal'])->name('modul.meninggal.tunjuk');
    Route::get('/modul/{slug}', [ModulController::class, 'tunjuk'])->name('modul.tunjuk');
    Route::post('/keluar', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
