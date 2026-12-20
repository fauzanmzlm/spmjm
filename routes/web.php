<?php

use App\Http\Controllers\DeathTemplateController;
use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\PublicPlaceholderController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::get('/video-pengenalan', [PublicPlaceholderController::class, 'videoPengenalan'])->name('video-pengenalan');
Route::get('/manual-pengguna', [PublicPlaceholderController::class, 'manualPengguna'])->name('manual-pengguna');

Route::middleware(['auth'])->group(function (): void {
    Route::get('/laporan/jururawat/{nurse}/pdf', [ReportController::class, 'nursePdf'])->name('nurses.pdf');
    Route::get('/laporan/akreditasi', [ReportController::class, 'accreditation'])->name('reports.accreditation');
    Route::get('/laporan/csv', [ReportController::class, 'csv'])->name('reports.csv');
    Route::get('/dokumen/{document}/muat-turun', DocumentDownloadController::class)->name('documents.download');
    Route::get('/meninggal-dunia/templat', DeathTemplateController::class)->name('deaths.template');
});
