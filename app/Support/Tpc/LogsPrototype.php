<?php

namespace App\Support\Tpc;

/**
 * Letter of Good Standing for a foreign nurse who leaves to work elsewhere. The fields follow form BKJ-BOR-TPC/GLO-8.
 *
 * @phpstan-import-type PrototypeScreen from Prototype
 */
class LogsPrototype
{
    /**
     * @var array<string, string>
     */
    public const STEPS = [
        '01' => 'Hantar permohonan',
        '02' => 'Semakan Unit TPC',
        '04' => 'Sedia surat',
        '05' => 'Pengesahan Pendaftar',
        '06' => 'Selesai',
    ];

    /**
     * @return array<string, PrototypeScreen>
     */
    public static function screens(): array
    {
        return [
            'senarai' => ['title' => 'Permohonan LOGS', 'role' => 'Fasiliti', 'code' => '01', 'questions' => []],
        ];
    }
}
