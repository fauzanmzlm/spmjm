<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class NurseProfileLookupCatalog
{
    public const KERAJAAN = 1;

    public const SWASTA = 2;

    public const LUAR_NEGARA = 3;

    /**
     * @return list<array{code: string, name: string}>
     */
    public static function races(): array
    {
        return [
            ['code' => 'MELAYU', 'name' => 'Melayu'],
            ['code' => 'CINA', 'name' => 'Cina'],
            ['code' => 'INDIA', 'name' => 'India'],
            ['code' => 'BUMIPUTERA_SABAH', 'name' => 'Bumiputera Sabah'],
            ['code' => 'BUMIPUTERA_SARAWAK', 'name' => 'Bumiputera Sarawak'],
            ['code' => 'ORANG_ASLI', 'name' => 'Orang Asli'],
            ['code' => 'LAIN', 'name' => 'Lain-lain'],
        ];
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public static function religions(): array
    {
        return [
            ['code' => 'ISLAM', 'name' => 'Islam'],
            ['code' => 'BUDDHA', 'name' => 'Buddha'],
            ['code' => 'HINDU', 'name' => 'Hindu'],
            ['code' => 'KRISTIAN', 'name' => 'Kristian'],
            ['code' => 'LAIN', 'name' => 'Lain-lain'],
        ];
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public static function sponsorships(): array
    {
        return [
            ['code' => 'KKM', 'name' => 'KKM'],
            ['code' => 'JPA', 'name' => 'JPA'],
            ['code' => 'MARA', 'name' => 'MARA'],
            ['code' => 'SENDIRI', 'name' => 'Sendiri'],
            ['code' => 'LAIN', 'name' => 'Lain-lain'],
        ];
    }

    /**
     * @return list<array{id: int, code: string, name: string}>
     */
    public static function maritalStatuses(): array
    {
        return [
            ['id' => 1, 'code' => 'BUJANG', 'name' => 'Bujang'],
            ['id' => 2, 'code' => 'BERKAHWIN', 'name' => 'Berkahwin'],
            ['id' => 3, 'code' => 'DUDA', 'name' => 'Duda'],
            ['id' => 4, 'code' => 'JANDA', 'name' => 'Janda'],
            ['id' => 5, 'code' => 'BALU', 'name' => 'Balu'],
        ];
    }

    /**
     * @return list<array{id: int, code: string, name: string}>
     */
    public static function iptTypes(): array
    {
        return [
            ['id' => 1, 'code' => 'IPTA', 'name' => 'IPTA'],
            ['id' => 2, 'code' => 'IPTS', 'name' => 'IPTS'],
        ];
    }

    /**
     * @return list<array{id: int, code: string, name: string}>
     */
    public static function studyModes(): array
    {
        return [
            ['id' => 1, 'code' => 'SEPENUH_MASA', 'name' => 'SEPENUH MASA'],
            ['id' => 2, 'code' => 'PJJ', 'name' => 'PJJ'],
        ];
    }

    /**
     * @return list<array{code: string, name: string, type: int}>
     */
    public static function institutions(): array
    {
        return [
            [
                'code' => 'ILKKM_BM',
                'name' => 'ILKKM Bukit Mertajam, Pulau Pinang (Kejururawatan)',
                'type' => self::KERAJAAN,
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function months(): array
    {
        return [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Mac',
            4 => 'April',
            5 => 'Mei',
            6 => 'Jun',
            7 => 'Julai',
            8 => 'Ogos',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Disember',
        ];
    }

    /**
     * @return array<int, int>
     */
    public static function years(): array
    {
        $years = range((int) now()->year, 1960);
        $combined = array_combine($years, $years);

        return $combined === false ? [] : $combined;
    }

    /**
     * @return array<int, string>
     */
    public static function institutionTypes(): array
    {
        return [
            self::KERAJAAN => 'Kerajaan',
            self::SWASTA => 'Swasta',
            self::LUAR_NEGARA => 'Luar Negara',
        ];
    }

    public static function sync(): void
    {
        self::syncTable('races', self::races());
        self::syncTable('religions', self::religions());
        self::syncTable('sponsorships', self::sponsorships());
        self::syncMaritalStatuses();
        self::syncTable('training_institutions', self::institutions());
    }

    public static function syncMaritalStatuses(): void
    {
        self::syncFixedIds('marital_statuses', self::maritalStatuses());
    }

    public static function syncIptTypes(): void
    {
        self::syncFixedIds('ipt_types', self::iptTypes());
    }

    public static function syncStudyModes(): void
    {
        self::syncFixedIds('study_modes', self::studyModes());
    }

    /**
     * @param  list<array{id: int, code: string, name: string}>  $rows
     */
    private static function syncFixedIds(string $table, array $rows): void
    {
        $now = now();

        foreach ($rows as $row) {
            $existing = DB::table($table)->where('code', $row['code'])->first();
            $values = [
                'name' => $row['name'],
                'is_active' => true,
                'updated_at' => $now,
            ];

            if ($existing) {
                DB::table($table)->where('id', $existing->id)->update($values);

                continue;
            }

            if (DB::table($table)->where('id', $row['id'])->exists()) {
                continue;
            }

            DB::table($table)->insert($values + [
                'id' => $row['id'],
                'code' => $row['code'],
                'created_at' => $now,
            ]);
        }
    }

    public static function fillDemoNurses(): void
    {
        $institutionId = DB::table('training_institutions')->where('code', 'ILKKM_BM')->value('id');
        $sponsorshipId = DB::table('sponsorships')->where('code', 'KKM')->value('id');
        $raceId = DB::table('races')->where('code', 'MELAYU')->value('id');
        $religionId = DB::table('religions')->where('code', 'ISLAM')->value('id');

        if (! $institutionId || ! $sponsorshipId) {
            return;
        }

        DB::table('nurses')
            ->whereIn('staff_no', ['N001', 'N002', 'N003', 'N004', 'N005', 'N006'])
            ->whereNull('training_institution_id')
            ->update([
                'race_id' => $raceId,
                'religion_id' => $religionId,
                'training_institution_type' => self::KERAJAAN,
                'training_institution_id' => $institutionId,
                'sponsorship_id' => $sponsorshipId,
                'intake_month' => 7,
                'intake_year' => 1995,
                'training_started_on' => '1995-07-01',
                'training_ended_on' => '1998-06-30',
                'board_exam_on' => '1998-06-01',
                'updated_at' => now(),
            ]);
    }

    /**
     * @param  list<array{code: string, name: string, type?: int}>  $rows
     */
    private static function syncTable(string $table, array $rows): void
    {
        $now = now();

        foreach ($rows as $row) {
            $existing = DB::table($table)->where('code', $row['code'])->first();
            $values = [
                'name' => $row['name'],
                'is_active' => true,
                'updated_at' => $now,
            ];

            if (array_key_exists('type', $row)) {
                $values['type'] = $row['type'];
            }

            if ($existing) {
                DB::table($table)->where('id', $existing->id)->update($values);

                continue;
            }

            DB::table($table)->insert($values + [
                'code' => $row['code'],
                'created_at' => $now,
            ]);
        }
    }
}
