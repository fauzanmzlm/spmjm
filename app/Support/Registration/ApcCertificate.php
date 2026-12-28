<?php

namespace App\Support\Registration;

use App\Models\NurseLicense;
use App\Models\Payment;
use App\Models\RegistrationApplication;
use App\Support\Workflow\QrCode;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * The annual practising certificate, worded as in the Fourth Schedule of the Nurses Registration Regulations 1985. The
 * code and the start date are ours. Without a licence it is a draft.
 */
class ApcCertificate
{
    /**
     * @return array{isDraft: bool, number: string|null, name: string, icNo: string, title: string, ljmNo: string, issuedOn: string|null, startsOn: string|null, expiresOn: string, receipt: Payment|null, registrarName: string|null, qrCode: string|null}
     */
    public static function data(RegistrationApplication $application, ?NurseLicense $license): array
    {
        return [
            'isDraft' => $license === null,
            'number' => $license?->license_no,
            'name' => mb_strtoupper((string) $application->nurse_name),
            'icNo' => (string) $application->ic_no,
            'title' => $application->apcType?->code === 'JB' ? 'Jururawat' : (string) $application->apcType?->name,
            'ljmNo' => (string) $application->ljm_no,
            'issuedOn' => $license?->issued_at->locale('ms')->translatedFormat('j\h\b. F Y'),
            'startsOn' => $license?->starts_at->format('d/m/Y'),
            'expiresOn' => ($license->expires_at ?? now()->setDate($application->year, 12, 31))->locale('ms')->translatedFormat('j\h\b F Y'),
            'receipt' => $application->payments()->whereNotNull('paid_at')->latest('id')->first(),
            'registrarName' => $license?->registrar_name,
            'qrCode' => $license ? QrCode::png($license->verificationUrl()) : null,
        ];
    }

    public static function render(RegistrationApplication $application, ?NurseLicense $license): string
    {
        return Pdf::loadView('reports.apc-certificate', self::data($application, $license))->setPaper('a4')->output();
    }
}
