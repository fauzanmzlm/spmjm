<?php

namespace App\Http\Controllers;

use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\AuditLogger;
use App\Support\LicenseRules;
use App\Support\NurseProfilePdf;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function nursePdf(Request $request, Nurse $nurse): Response
    {
        abort_unless(AccessScope::canViewNurse(auth()->user(), $nurse), 403);

        $isBrief = $request->query('versi') === 'ringkas';
        AuditLogger::log('export', $nurse, meta: ['format' => 'pdf', 'version' => $isBrief ? 'ringkas' : 'penuh']);

        return NurseProfilePdf::make($nurse, auth()->user(), $isBrief)
            ->stream('profil-'.$nurse->staff_no.($isBrief ? '-ringkas' : '').'.pdf');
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
