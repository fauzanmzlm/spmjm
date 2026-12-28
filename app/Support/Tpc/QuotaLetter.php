<?php

namespace App\Support\Tpc;

use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * The decision letter for a quota application. It is a draft until the registrar decides, and frozen once sent.
 */
class QuotaLetter
{
    /**
     * @return array{application: TpcQuotaApplication, facilityName: string, address: string, isDraft: bool, isApproved: bool, isRejected: bool, date: string|null, rows: array<string, string>}
     */
    public static function data(TpcQuotaApplication $application, ?TpcQuota $quota, bool $isDraft): array
    {
        $isRejected = ! $isDraft && ! $application->isApproved();

        return [
            'application' => $application,
            'facilityName' => $application->facility->name,
            'address' => (string) ($application->form_data['alamat'] ?? ''),
            'isDraft' => $isDraft,
            'isRejected' => $isRejected,
            'date' => $isDraft ? null : $application->decided_at?->format('d/m/Y'),
            'rows' => $isRejected ? [] : self::approvedRows($application, $quota),
        ];
    }

    public static function render(TpcQuotaApplication $application, ?TpcQuota $quota, bool $isDraft): string
    {
        return Pdf::loadView('reports.tpc-quota-letter', self::data($application, $quota, $isDraft))->setPaper('a4')->output();
    }

    /**
     * Save the final letter with the application and return its path on the private disk. A quota is never granted
     * without its letter, so a failed write stops the step.
     */
    public static function store(TpcQuotaApplication $application, ?TpcQuota $quota): string
    {
        $path = $application->storageDirectory().'/surat-keputusan.pdf';

        if (! Storage::disk('local')->put($path, self::render($application, $quota, isDraft: false))) {
            report(new RuntimeException("Quota letter could not be written to {$path}."));

            throw ValidationException::withMessages([
                'status' => 'Surat tidak dapat disimpan, jadi ia belum dihantar. Cuba lagi atau hubungi pentadbir sistem.',
            ]);
        }

        return $path;
    }

    /**
     * @return array<string, string>
     */
    private static function approvedRows(TpcQuotaApplication $application, ?TpcQuota $quota): array
    {
        $approved = (int) $application->approved_count;

        if ($application->type === 'AK') {
            $total = $quota?->count ?? (int) $application->base_quota_count + $approved;

            return [
                'Bilangan diluluskan' => "Tambahan {$approved} orang",
                'Jumlah selepas tambahan' => "Jumlah kuota {$total} orang",
                'Sah hingga' => $quota
                    ? "{$quota->expires_on->format('d/m/Y')} (tarikh tamat kuota semasa dikekalkan)"
                    : 'Tarikh tamat kuota semasa dikekalkan',
            ];
        }

        return [
            'Bilangan diluluskan' => "{$approved} orang",
            'Tempoh sah' => match (true) {
                $quota !== null => "{$quota->starts_on->format('d/m/Y')} hingga {$quota->expires_on->format('d/m/Y')}",
                $application->type === 'RK' => '3 tahun, bersambung dari tarikh tamat kuota semasa. Jika kuota telah tamat, berkuat kuasa dari tarikh keputusan',
                default => '3 tahun, berkuat kuasa dari tarikh keputusan',
            },
        ];
    }
}
