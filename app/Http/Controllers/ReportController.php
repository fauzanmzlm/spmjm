<?php

namespace App\Http\Controllers;

use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\AuditLogger;
use App\Support\LicenseRules;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function nursePdf(Nurse $nurse)
    {
        abort_unless(AccessScope::canViewNurse(auth()->user(), $nurse), 403);

        $nurse->load(['grade', 'ward', 'facility', 'licenses.licenseType', 'placements.ward', 'documents.documentType', 'credentials']);
        AuditLogger::log('export', $nurse, meta: ['format' => 'pdf']);

        return Pdf::loadView('reports.nurse-profile', [
            'nurse' => $nurse,
            'user' => auth()->user(),
        ])->download('profil-'.$nurse->staff_no.'.pdf');
    }

    public function accreditation()
    {
        abort_unless(AccessScope::canExport(auth()->user()), 403);

        $nurses = AccessScope::nurses(
            Nurse::query()->with(['grade', 'ward', 'licenses.licenseType', 'cpdRecords']),
            auth()->user()
        )->orderBy('name')->get();

        AuditLogger::log('export', Nurse::class, meta: ['format' => 'pdf', 'report' => 'accreditation']);

        return Pdf::loadView('reports.accreditation', [
            'nurses' => $nurses,
        ])->download('pek-akreditasi.pdf');
    }

    public function csv(): StreamedResponse
    {
        abort_unless(AccessScope::canExport(auth()->user()), 403);

        $nurses = AccessScope::nurses(
            Nurse::query()->with(['grade', 'ward', 'licenses.licenseType']),
            auth()->user()
        )->orderBy('name')->get();

        AuditLogger::log('export', Nurse::class, meta: ['format' => 'csv']);

        return response()->streamDownload(function () use ($nurses): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['No. staf', 'Nama', 'No. KP', 'Gred', 'Wad', 'Lesen', 'Kelengkapan']);

            foreach ($nurses as $nurse) {
                fputcsv($handle, [
                    $nurse->staff_no,
                    $nurse->name,
                    AccessScope::maskIc($nurse->ic_no, auth()->user(), $nurse),
                    $nurse->grade?->name,
                    $nurse->ward?->name,
                    LicenseRules::statusLabel($nurse),
                    $nurse->completeness_score,
                ]);
            }

            fclose($handle);
        }, 'laporan-jururawat.csv');
    }
}
