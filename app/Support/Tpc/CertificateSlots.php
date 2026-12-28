<?php

namespace App\Support\Tpc;

use App\Models\Facility;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Models\TpcQuota;
use App\Models\User;

/**
 * How many of a facility's quota places are taken. A nurse takes one place, whether through a certificate, a running
 * application or both. Elective nurses take none.
 */
readonly class CertificateSlots
{
    private function __construct(
        public int $quota,
        public int $used,
    ) {}

    public static function for(Facility $facility, ?TpcCertificateApplication $except = null): self
    {
        $holders = TpcCertificate::query()
            ->forEmployment()
            ->inForce()
            ->whereBelongsTo($facility)
            ->with('nurse:id,passport_no,nationality')
            ->get(['id', 'tpc_nurse_id'])
            ->toBase()
            ->map(fn (TpcCertificate $certificate): string => self::person($certificate->nurse));

        $applicants = TpcCertificateApplication::query()
            ->where('type', '!=', 'ET')
            ->running()
            ->whereBelongsTo($facility)
            ->when($except, fn ($query) => $query->whereKeyNot($except->getKey()))
            ->with('nurse:id,passport_no,nationality')
            ->get(['id', 'tpc_nurse_id', 'passport_no', 'nationality'])
            ->toBase()
            ->map(fn (TpcCertificateApplication $application): string => self::person($application->nurse ?? $application));

        return new self(
            quota: (int) TpcQuota::currentFor($facility->id)?->count,
            used: $holders->merge($applicants)->unique()->count(),
        );
    }

    public function remaining(): int
    {
        return max(0, $this->quota - $this->used);
    }

    public function summary(): string
    {
        return "Kuota {$this->quota} · digunakan {$this->used} · baki {$this->remaining()}";
    }

    /**
     * The facility's places in words, or null for someone who does not apply for a facility.
     */
    public static function noticeFor(User $user): ?string
    {
        return $user->isRole('fasiliti') && $user->facility?->quotaForm()
            ? self::for($user->facility)->summary().'. Jururawat asing yang belum dimasukkan ke dalam sistem tidak dikira.'
            : null;
    }

    /**
     * A renewal may carry a new passport number, so a nurse on record is known by the number on that record.
     */
    private static function person(TpcNurse|TpcCertificateApplication $person): string
    {
        return "{$person->passport_no}|{$person->nationality}";
    }
}
