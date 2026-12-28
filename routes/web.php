<?php

use App\Http\Controllers\ApcVerificationController;
use App\Http\Controllers\DeathTemplateController;
use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\PublicPlaceholderController;
use App\Http\Controllers\RegistrationFileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TpcCertificateFileController;
use App\Http\Controllers\TpcQuotaFileController;
use App\Http\Controllers\TpcVerificationController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::get('/video-pengenalan', [PublicPlaceholderController::class, 'videoPengenalan'])->name('video-pengenalan');
Route::get('/manual-pengguna', [PublicPlaceholderController::class, 'manualPengguna'])->name('manual-pengguna');

Route::get('/sahkan-tpc/{token}', TpcVerificationController::class)->middleware('throttle:60,1')->name('tpc.verify');
Route::get('/sahkan-apc/{token}', ApcVerificationController::class)->middleware('throttle:60,1')->name('apc.verify');

Route::middleware(['auth'])->group(function (): void {
    Route::get('/laporan/jururawat/{nurse}/pdf', [ReportController::class, 'nursePdf'])->name('nurses.pdf');
    Route::get('/laporan/akreditasi', [ReportController::class, 'accreditation'])->name('reports.accreditation');
    Route::get('/laporan/csv', [ReportController::class, 'csv'])->name('reports.csv');
    Route::get('/dokumen/{document}/muat-turun', DocumentDownloadController::class)->name('documents.download');
    Route::get('/meninggal-dunia/templat', DeathTemplateController::class)->name('deaths.template');
    Route::get('/tpc/kuota/{application}/lampiran/{kind}/{index}', [TpcQuotaFileController::class, 'attachment'])
        ->whereNumber('index')
        ->name('tpc.quota.attachment');
    Route::get('/tpc/kuota/{application}/surat', [TpcQuotaFileController::class, 'letter'])->name('tpc.quota.letter');
    Route::get('/tpc/kuota-lama/{quota}/surat', [TpcQuotaFileController::class, 'legacyLetter'])->name('tpc.quota.legacy-letter');
    Route::get('/tpc/sijil/{application}/lampiran/{kind}/{index}', [TpcCertificateFileController::class, 'attachment'])
        ->whereNumber('index')
        ->name('tpc.certificate.attachment');
    Route::get('/tpc/sijil/{application}/bayaran/{payment}', [TpcCertificateFileController::class, 'payment'])->name('tpc.certificate.payment');
    Route::get('/tpc/sijil/{application}/kad', [TpcCertificateFileController::class, 'card'])->name('tpc.certificate.card');
    Route::get('/tpc/sijil/{application}/surat', [TpcCertificateFileController::class, 'letter'])->name('tpc.certificate.letter');
    Route::get('/pendaftaran/{application}/lampiran/{kind}/{index}', [RegistrationFileController::class, 'attachment'])
        ->whereNumber('index')
        ->name('registration.attachment');
    Route::get('/pendaftaran/{application}/bayaran/{payment}', [RegistrationFileController::class, 'payment'])->name('registration.payment');
    Route::get('/pendaftaran/{application}/dokumen', [RegistrationFileController::class, 'document'])->name('registration.document');
});
