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
     * @return list<array{id: int, code: string, name: string}>
     */
    public static function workFields(): array
    {
        return [
            ['id' => 1, 'code' => '1', 'name' => 'PERUBATAN AM'],
            ['id' => 2, 'code' => '2', 'name' => 'BAYI MENYUSU(NURSERI)'],
            ['id' => 3, 'code' => '3', 'name' => 'DERMATOLOGI'],
            ['id' => 4, 'code' => '4', 'name' => 'PENYAKIT BERJANGKIT'],
            ['id' => 5, 'code' => '5', 'name' => 'PENYAKIT TB DAN DADA'],
            ['id' => 6, 'code' => '6', 'name' => 'KUSTA'],
            ['id' => 7, 'code' => '7', 'name' => 'PSYCHIATRIC'],
            ['id' => 8, 'code' => '8', 'name' => 'MENGESAN DADAH'],
            ['id' => 9, 'code' => '9', 'name' => 'DETOXIFIKASI'],
            ['id' => 10, 'code' => '10', 'name' => 'PEMBEDAHAN AM'],
            ['id' => 11, 'code' => '11', 'name' => 'OTOPAEDIK'],
            ['id' => 12, 'code' => '12', 'name' => 'TELINGA, HIDUNG DAN TEKAK'],
            ['id' => 13, 'code' => '13', 'name' => 'OPHTHALMOLOGI'],
            ['id' => 14, 'code' => '14', 'name' => 'GYNAECOLOGI'],
            ['id' => 15, 'code' => '15', 'name' => 'OBSTETRIK'],
            ['id' => 16, 'code' => '16', 'name' => 'RADIOTHERAPHY DAN ONCOLOGY'],
            ['id' => 17, 'code' => '17', 'name' => 'NEUROLOGI'],
            ['id' => 18, 'code' => '18', 'name' => 'NEURO-SURGERI'],
            ['id' => 19, 'code' => '19', 'name' => 'NEPHROLOGI'],
            ['id' => 20, 'code' => '20', 'name' => 'UROLOGI'],
            ['id' => 21, 'code' => '21', 'name' => 'CARDIOLOGI'],
            ['id' => 22, 'code' => '22', 'name' => 'CARDIO-THORACIA SURGERI'],
            ['id' => 23, 'code' => '23', 'name' => 'PLASTIC SURGERY'],
            ['id' => 24, 'code' => '24', 'name' => 'DENTAL'],
            ['id' => 25, 'code' => '25', 'name' => 'PEMBEDAHAN TANGAN DAN MIKRO'],
            ['id' => 26, 'code' => '26', 'name' => 'TANPA KLASIFIKASI DAN LAIN-LAIN'],
            ['id' => 27, 'code' => '27', 'name' => 'HEPATOBILIARI'],
            ['id' => 28, 'code' => '28', 'name' => 'HEPATOLOGI'],
            ['id' => 29, 'code' => '29', 'name' => 'BURNS'],
            ['id' => 30, 'code' => '30', 'name' => 'HAEMATOLOGI'],
            ['id' => 31, 'code' => '31', 'name' => 'PERUBATAN PEADIATRIK'],
            ['id' => 32, 'code' => '32', 'name' => 'DERMATOLOGI PEADIATRIK'],
            ['id' => 33, 'code' => '33', 'name' => 'PSYCHIATRIC PEADIATRIK'],
            ['id' => 34, 'code' => '34', 'name' => 'PEMBEDAHAN PEADIATRIK'],
            ['id' => 35, 'code' => '35', 'name' => 'OTOPAEDIK PEADIATRIK'],
            ['id' => 36, 'code' => '36', 'name' => 'TELINGA, HIDUNG DAN TEKAK PEADIATRIK'],
            ['id' => 37, 'code' => '37', 'name' => 'OPHTHALMOLOGI PEADIATRIK'],
            ['id' => 38, 'code' => '38', 'name' => 'GYNAECOLOGI PEADIATRIK'],
            ['id' => 39, 'code' => '39', 'name' => 'RADIOTHERAPHY DAN ONCOLOGY PEADIATRIK'],
            ['id' => 40, 'code' => '40', 'name' => 'NEUROLOGI PEADIATRIK'],
            ['id' => 41, 'code' => '41', 'name' => 'NEURO-SURGERI PEADIATRIK'],
            ['id' => 42, 'code' => '42', 'name' => 'NEPHROLOGI PEADIATRIK'],
            ['id' => 43, 'code' => '43', 'name' => 'UROLOGI PEADIATRIK'],
            ['id' => 44, 'code' => '44', 'name' => 'PLASTIC SURGERY PEADIATRIK'],
            ['id' => 45, 'code' => '45', 'name' => 'DENTAL PEADIATRIK'],
            ['id' => 46, 'code' => '46', 'name' => 'PEMBEDAHAN TANGAN DAN MIKRO PEADIATRIK'],
            ['id' => 47, 'code' => '47', 'name' => 'BURNS PEADIATRIK'],
            ['id' => 48, 'code' => '48', 'name' => 'HEMATOLOGI PEADIATRIK'],
            ['id' => 49, 'code' => '49', 'name' => 'OPERATION THEATRE'],
            ['id' => 50, 'code' => '50', 'name' => 'INTENSIVE CARE UNIT (ICU)'],
            ['id' => 51, 'code' => '51', 'name' => 'CORONARY CARE UNIT (CCU)'],
            ['id' => 52, 'code' => '52', 'name' => 'NEONATE INTENSIVE CARE UNIT (NICU)'],
            ['id' => 53, 'code' => '53', 'name' => 'KOMUNITI KESIHATAN'],
            ['id' => 54, 'code' => '54', 'name' => 'KOLEJ'],
            ['id' => 55, 'code' => '55', 'name' => 'KEJURURAWATAN'],
            ['id' => 56, 'code' => '56', 'name' => 'NEONATAL'],
            ['id' => 57, 'code' => '57', 'name' => 'LAIN-LAIN'],
            ['id' => 58, 'code' => '58', 'name' => 'CASUALTY'],
            ['id' => 59, 'code' => '59', 'name' => 'OUT PATIENT DEPARTMENT'],
            ['id' => 60, 'code' => '60', 'name' => 'PEDIATRIK ICU'],
            ['id' => 61, 'code' => '61', 'name' => 'MULTI DISIPLIN'],
            ['id' => 62, 'code' => '62', 'name' => 'HAEMODIALYSIS'],
            ['id' => 63, 'code' => '63', 'name' => 'EYE'],
            ['id' => 64, 'code' => '64', 'name' => 'EAR NOSE & THROAT'],
            ['id' => 65, 'code' => '65', 'name' => 'KLINIK'],
            ['id' => 66, 'code' => '66', 'name' => 'ENDOSCOPY UNIT'],
            ['id' => 67, 'code' => '67', 'name' => 'PRIVATE NURSE'],
            ['id' => 68, 'code' => '68', 'name' => 'GENERAL WARD'],
            ['id' => 69, 'code' => '69', 'name' => 'INDUSTRIAL NURSE'],
            ['id' => 70, 'code' => '70', 'name' => 'CARDIOVASCULAR SURGERY'],
            ['id' => 71, 'code' => '71', 'name' => 'PEDIATRIK'],
            ['id' => 72, 'code' => '72', 'name' => 'ONCOLOGY'],
            ['id' => 73, 'code' => '73', 'name' => 'TIADA PENGALAMAN'],
            ['id' => 74, 'code' => '74', 'name' => 'CARDIAC SURGERY'],
            ['id' => 75, 'code' => '75', 'name' => 'TIADA MAKLUMAT'],
            ['id' => 76, 'code' => '76', 'name' => 'BLOOD BANK'],
            ['id' => 77, 'code' => '77', 'name' => 'CARDIAC OPERATION THEATRE'],
            ['id' => 78, 'code' => '78', 'name' => 'PALLIATIVE CARE'],
            ['id' => 79, 'code' => '79', 'name' => 'REHABILITATION'],
            ['id' => 80, 'code' => '80', 'name' => 'CARDIOLOGY - CATH LAB NURSE'],
            ['id' => 81, 'code' => '81', 'name' => 'CARDIO-VASCULAR AND THORACIC OT'],
            ['id' => 82, 'code' => '82', 'name' => 'CARDIO THORACIC OT'],
            ['id' => 83, 'code' => '83', 'name' => 'NURSING HOME'],
            ['id' => 84, 'code' => '84', 'name' => 'SCHOOL NURSE'],
            ['id' => 85, 'code' => '85', 'name' => 'CARDIOTHORACIC'],
        ];
    }

    /**
     * @return list<array{id: int, code: string, name: string}>
     */
    public static function jobTitles(): array
    {
        return [
            ['id' => 1, 'code' => '1', 'name' => 'JURURAWAT'],
            ['id' => 2, 'code' => '2', 'name' => 'INSTRUKTOR KLINIKAL'],
            ['id' => 3, 'code' => '3', 'name' => 'PENGAJAR'],
            ['id' => 4, 'code' => '4', 'name' => 'PAKAR RUJUK'],
            ['id' => 5, 'code' => 'VOLUNTEER_NURSE', 'name' => 'VOLUNTEER NURSE'],
            ['id' => 6, 'code' => 'LAIN_LAIN', 'name' => 'LAIN-LAIN'],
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

    public static function syncWorkFields(): void
    {
        self::syncFixedIds('work_fields', self::workFields());
    }

    public static function syncJobTitles(): void
    {
        self::syncFixedIds('job_titles', self::jobTitles());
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
