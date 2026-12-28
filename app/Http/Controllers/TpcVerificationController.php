<?php

namespace App\Http\Controllers;

use App\Models\TpcCertificate;
use Illuminate\Http\Response;

/**
 * The public page behind the code on a TPC card. It says whether the certificate is valid, for whom and where, and
 * leaves out the passport number, the photo and why a certificate was cancelled.
 */
class TpcVerificationController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const STATUS_LABELS = [
        TpcCertificate::VALID => 'SAH / VALID',
        TpcCertificate::UPCOMING => 'BELUM BERMULA / NOT YET VALID',
        TpcCertificate::EXPIRED => 'TAMAT / EXPIRED',
        TpcCertificate::CANCELLED => 'DIBATALKAN / CANCELLED',
    ];

    public function __invoke(string $token): Response
    {
        $certificate = TpcCertificate::query()->with(['nurse', 'facility'])->where('verification_token', $token)->first();

        return response()
            ->view('public.tpc-verification', [
                'certificate' => $certificate,
                'statusLabel' => $certificate ? self::STATUS_LABELS[$certificate->status()] : null,
                'isValid' => $certificate?->status() === TpcCertificate::VALID,
            ], $certificate ? 200 : 404)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
