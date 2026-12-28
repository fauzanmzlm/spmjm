<?php

namespace App\Support\Registration;

use App\Models\NurseLicense;
use App\Models\RegistrationApplication;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * The letter confirming that a nurse's name stays on the register. Its wording is ours until the ministry provides a
 * sample. Without a licence it is a draft.
 */
class RonLetter
{
    /**
     * @return array{isDraft: bool, referenceNo: string, number: string|null, date: string|null, rows: array<string, string>, registrarName: string|null}
     */
    public static function data(RegistrationApplication $application, ?NurseLicense $license): array
    {
        $onApproval = 'Diberi semasa kelulusan';

        return [
            'isDraft' => $license === null,
            'referenceNo' => (string) $application->reference_no,
            'number' => $license?->license_no,
            'date' => $license?->issued_at->format('d/m/Y'),
            'rows' => [
                'Nama' => mb_strtoupper((string) $application->nurse_name),
                'No. KP' => (string) $application->ic_no,
                'No. Pendaftaran LJM' => (string) $application->ljm_no,
                'No. RON' => $license?->license_no ?? $onApproval,
                'Tempoh' => $license
                    ? "{$license->starts_at->format('d/m/Y')} hingga {$license->expires_at->format('d/m/Y')}"
                    : $onApproval,
            ],
            'registrarName' => $license?->registrar_name,
        ];
    }

    public static function render(RegistrationApplication $application, ?NurseLicense $license): string
    {
        return Pdf::loadView('reports.ron-letter', self::data($application, $license))->setPaper('a4')->output();
    }
}
