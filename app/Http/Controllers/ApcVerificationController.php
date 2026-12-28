<?php

namespace App\Http\Controllers;

use App\Models\NurseLicense;
use Illuminate\Http\Response;

/**
 * The public page behind the code on an APC. It says whether the certificate is valid, for whom and where, and leaves
 * out the IC number and why a certificate was cancelled.
 */
class ApcVerificationController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const STATUS_LABELS = [
        NurseLicense::VALID => 'SAH / VALID',
        NurseLicense::UPCOMING => 'BELUM BERMULA / NOT YET VALID',
        NurseLicense::ENDED => 'TAMAT / EXPIRED',
        NurseLicense::STATUS_SUSPENDED => 'DIGANTUNG / SUSPENDED',
        NurseLicense::STATUS_CANCELLED => 'DIBATALKAN / CANCELLED',
    ];

    private const NOT_TODAY = 'TIDAK SAH HARI INI / NOT VALID TODAY';

    /**
     * A nurse under disciplinary action may not practise although the certificate itself still runs. The page says so
     * without the reason.
     */
    public function __invoke(string $token): Response
    {
        $license = NurseLicense::query()
            ->with('nurse')
            ->whereRelation('licenseType', 'code', 'APC')
            ->where('verification_token', $token)
            ->first();
        $validity = $license?->validity();
        $isBarred = $validity === NurseLicense::VALID && $license->nurse->hasDisciplinaryCase();

        return response()
            ->view('public.apc-verification', [
                'license' => $license,
                'statusLabel' => $isBarred ? self::NOT_TODAY : (self::STATUS_LABELS[$validity] ?? null),
                'isValid' => $validity === NurseLicense::VALID && ! $isBarred,
            ], $license ? 200 : 404)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
