<?php

namespace App\Support\Tpc;

use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Support\Workflow\StoredPdf;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * The confirmation letter to the Immigration Department that goes with a certificate. Its wording is ours until the
 * ministry provides a sample. Without a certificate it is a draft.
 */
class CertificateLetter
{
    /**
     * @return array{application: TpcCertificateApplication, isDraft: bool, date: string|null, rows: array<string, string>, registrarName: string|null}
     */
    public static function data(TpcCertificateApplication $application, ?TpcCertificate $certificate): array
    {
        $onApproval = 'Diberi semasa pengesahan';

        return [
            'application' => $application,
            'isDraft' => $certificate === null,
            'date' => $certificate?->issued_on->format('d/m/Y'),
            'rows' => [
                'Nama' => mb_strtoupper((string) $application->nurse_name),
                'No. pasport' => (string) $application->passport_no,
                'Warganegara' => (string) $application->nationality,
                'No. TPC' => $certificate?->tpc_no ?? $application->knownTpcNo() ?? $onApproval,
                ...($application->isElective() ? ['Jenis' => 'Penempatan elektif', 'Institusi pemohon' => $application->facility->name] : []),
                'Tempat amalan' => $application->placeOfPractice(),
                'Tempoh sah' => $certificate
                    ? "{$certificate->starts_on->format('d/m/Y')} hingga {$certificate->expires_on->format('d/m/Y')}"
                    : $onApproval,
            ],
            'registrarName' => $certificate?->registrar_name,
        ];
    }

    public static function render(TpcCertificateApplication $application, ?TpcCertificate $certificate): string
    {
        return Pdf::loadView('reports.tpc-certificate-letter', self::data($application, $certificate))->setPaper('a4')->output();
    }

    /**
     * Freeze the final letter and return its path on the private disk.
     */
    public static function store(TpcCertificateApplication $application, TpcCertificate $certificate): string
    {
        return StoredPdf::put(
            "{$application->storageDirectory()}/surat.pdf",
            self::render($application, $certificate),
            'Surat tidak dapat disimpan, jadi sijil belum disahkan. Cuba lagi atau hubungi pentadbir sistem.',
        );
    }
}
