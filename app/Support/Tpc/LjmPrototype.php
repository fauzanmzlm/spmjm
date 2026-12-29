<?php

namespace App\Support\Tpc;

/**
 * Registration with the Malaysian Nursing Board for Malaysians trained as nurses overseas (MTO). The fields follow
 * Borang A of the board's MTO registration form.
 *
 * @phpstan-import-type PrototypeScreen from Prototype
 */
class LjmPrototype
{
    /**
     * @var array<string, string>
     */
    public const STEPS = [
        '01' => 'Hantar permohonan',
        '03' => 'Semakan Unit TPC',
        '06' => 'Bayar peperiksaan RM30',
        '06B' => 'Keputusan peperiksaan',
        '07' => 'Bayar pendaftaran RM25',
        '08' => 'Perakuan Pendaftaran',
    ];

    /**
     * @return array<string, PrototypeScreen>
     */
    public static function screens(): array
    {
        return [
            'senarai' => ['title' => 'Pendaftaran LJM (MTO)', 'role' => 'Unit TPC', 'code' => '02', 'questions' => ['S-39']],
        ];
    }
}
