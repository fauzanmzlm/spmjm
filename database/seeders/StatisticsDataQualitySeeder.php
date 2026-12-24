<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\Nurse;
use App\Models\Race;
use App\Models\State;
use App\Support\NursingGradeCatalog;
use Illuminate\Database\Seeder;

class StatisticsDataQualitySeeder extends Seeder
{
    /**
     * Demo nurses and facilities that exercise every Kualiti Data Statistik issue.
     */
    public function run(): void
    {
        $hospital = Facility::query()->where('code', 'HKL')->firstOrFail();
        $gradeId = NursingGradeCatalog::grade('JURURAWAT', 'U5')->id;
        $raceId = Race::query()->where('code', 'MELAYU')->value('id');
        $kualaLumpurId = State::query()->where('code', 'KUL')->value('id');

        $incompleteFacility = $this->seedIncompleteFacilities($kualaLumpurId);

        $complete = [
            'date_of_birth' => '1990-01-01',
            'gender' => 'Perempuan',
            'race_id' => $raceId,
            'nationality' => 'Malaysia',
            'grade_id' => $gradeId,
            'category' => 'Jururawat',
            'employment_status' => 'tetap',
            'current_status' => 'aktif',
            'requires_tpc' => false,
            'facility_id' => $hospital->id,
        ];

        $nurses = [
            'QD001' => ['name' => 'Hafizah Ismail', 'ic_no' => '900101145001', 'grade_id' => null],
            'QD002' => ['name' => 'Rajesh A/L Muniandy', 'ic_no' => '900101145002', 'facility_id' => null],
            'QD003' => ['name' => 'Lim Wei Xuan', 'ic_no' => '900101145003', 'facility_id' => $incompleteFacility->id],
            'QD004' => ['name' => 'Noraini Yusof', 'ic_no' => '900101145004', 'gender' => null],
            'QD005' => ['name' => 'Kavitha A/P Selvam', 'ic_no' => '900101145005', 'gender' => ''],
            'QD006' => ['name' => 'Ahmad Faizal Rahman', 'ic_no' => '900101145006', 'race_id' => null],
            'QD007' => ['name' => 'Chong Mei Yee', 'ic_no' => '900101145007', 'date_of_birth' => null],
            'QD008' => ['name' => 'Zainab Abdullah', 'ic_no' => '650615145008', 'date_of_birth' => now()->subYears(61)->toDateString()],
            'QD009' => ['name' => 'Suresh A/L Krishnan', 'ic_no' => '900101145009', 'grade_id' => null, 'gender' => null, 'race_id' => null],
            'QD010' => ['name' => 'Halimah Omar', 'ic_no' => '600101145010', 'grade_id' => null, 'date_of_birth' => now()->subYears(66)->toDateString(), 'current_status' => 'tidak_aktif'],
        ];

        foreach ($nurses as $staffNo => $overrides) {
            Nurse::query()->updateOrCreate(
                ['staff_no' => $staffNo],
                array_merge($complete, $overrides),
            );
        }
    }

    private function seedIncompleteFacilities(?int $kualaLumpurId): Facility
    {
        Facility::query()->updateOrCreate(
            ['code' => 'QD-NEG'],
            [
                'name' => 'Klinik Kesihatan Merbok',
                'state_id' => null,
                'type' => 'klinik_kesihatan',
                'sector' => 'kesihatan_awam',
                'hospital_category' => null,
                'is_active' => true,
            ],
        );

        Facility::query()->updateOrCreate(
            ['code' => 'QD-JEN'],
            [
                'name' => 'Hospital Jelebu',
                'state_id' => $kualaLumpurId,
                'type' => null,
                'sector' => 'perubatan',
                'hospital_category' => null,
                'is_active' => true,
            ],
        );

        Facility::query()->updateOrCreate(
            ['code' => 'QD-SEK'],
            [
                'name' => 'Hospital Banting',
                'state_id' => $kualaLumpurId,
                'type' => 'hospital',
                'sector' => null,
                'hospital_category' => null,
                'is_active' => true,
            ],
        );

        return Facility::query()->updateOrCreate(
            ['code' => 'QD-ALL'],
            [
                'name' => 'Klinik Desa Labu',
                'state_id' => null,
                'type' => null,
                'sector' => null,
                'hospital_category' => null,
                'is_active' => true,
            ],
        );
    }
}
