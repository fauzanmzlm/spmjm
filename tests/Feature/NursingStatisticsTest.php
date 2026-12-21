<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Nurse;
use App\Models\NurseQualification;
use App\Models\QualificationLevel;
use App\Models\Race;
use App\Models\Specialization;
use App\Models\User;
use App\Support\NursingGradeCatalog;
use App\Support\NursingStatistics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NursingStatisticsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Facility $kedahHospital;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();
        $this->kedahHospital = Facility::query()->where('code', 'HSB')->firstOrFail();
    }

    public function test_ahk5_counts_gender_race_and_age_band_per_grade_for_active_nurses_only(): void
    {
        $this->makeNurse('K001', 'Lelaki Cina', 'Lelaki', 'CINA', 30);
        $this->makeNurse('K002', 'Bersara', 'Lelaki', 'CINA', 30, status: 'tidak_aktif');

        $cells = $this->gradeRow((new NursingStatistics($this->admin))->ahk5(), 'Jururawat U9 (U42)');

        $this->assertSame(1, $cells['isian']);
        $this->assertSame(1, $cells['L_C']);
        $this->assertSame(1, $cells['L_bangsa']);
        $this->assertSame(1, $cells['L_26 - 30']);
        $this->assertSame(0, $cells['P_bangsa']);
    }

    public function test_ahk5_keeps_nurses_without_race_in_isian_but_reports_them_as_unclassified(): void
    {
        $this->makeNurse('K001', 'Tiada Bangsa', 'Perempuan', null, 40);

        $result = (new NursingStatistics($this->admin))->ahk5();
        $cells = $this->gradeRow($result, 'Jururawat U9 (U42)');

        $this->assertSame(1, $cells['isian']);
        $this->assertSame(0, $cells['P_bangsa']);
        $this->assertSame(1, $cells['P_36 - 40']);
        $this->assertSame(1, $result['unclassified']['race']);
    }

    public function test_ahk7_counts_post_basics_by_specialisation_id_or_matching_field_name(): void
    {
        $nurse = $this->makeNurse('K001', 'Dua Pos Basik', 'Perempuan', 'MELAYU', 35);
        $icu = Specialization::query()->where('name', 'Penjagaan Rapi')->firstOrFail();
        $midwifery = Specialization::query()->where('name', 'Kebidanan')->firstOrFail();
        $this->qualify($nurse, 'POS_BASIK', specializationId: $icu->id);
        $this->qualify($nurse, 'POS_BASIK', field: '  kebidanan ');
        $this->qualify($nurse, 'POS_BASIK', field: 'Bidang Tiada Dalam Senarai');

        $result = (new NursingStatistics($this->admin, facilityId: $this->kedahHospital->id))->ahk7();
        $cells = $this->gradeRow($result, 'Jururawat U9 (U42)');

        $this->assertSame(1, $cells["s{$icu->id}"]);
        $this->assertSame(1, $cells["s{$midwifery->id}"]);
        $this->assertSame(1, $result['unmatched']);
    }

    public function test_ahk13_counts_each_degree_level_once_per_nurse_under_the_facility_sector(): void
    {
        $nurse = $this->makeNurse('K001', 'Berijazah', 'Perempuan', 'MELAYU', 35);
        $this->qualify($nurse, 'SARJANA_MUDA');
        $this->qualify($nurse, 'SARJANA_MUDA');
        $this->qualify($nurse, 'SARJANA');

        $cells = $this->gradeRow((new NursingStatistics($this->admin))->ahk13(), 'Jururawat U9 (U42)');

        $this->assertSame(1, $cells['SARJANA_MUDA_perubatan']);
        $this->assertSame(1, $cells['SARJANA_MUDA_jumlah']);
        $this->assertSame(1, $cells['SARJANA_perubatan']);
        $this->assertSame(0, $cells['SARJANA_MUDA_kesihatan_awam']);
    }

    public function test_sector_filter_excludes_nurses_from_other_sectors(): void
    {
        $this->makeNurse('K001', 'Hospital Kedah', 'Perempuan', 'MELAYU', 35);

        $publicHealth = new NursingStatistics($this->admin, sector: 'kesihatan_awam');
        $medical = new NursingStatistics($this->admin, sector: 'perubatan');

        $this->assertSame(0, $publicHealth->summary()['total']);
        $this->assertSame(Nurse::query()->where('current_status', 'aktif')->count(), $medical->summary()['total']);
    }

    public function test_state_scoped_user_only_counts_nurses_in_their_state(): void
    {
        $this->makeNurse('K001', 'Hospital Kedah', 'Perempuan', 'MELAYU', 35);
        $kedahHr = User::query()->where('email', 'hr.kedah@profiling.demo')->firstOrFail();

        $statistics = new NursingStatistics($kedahHr);

        $this->assertSame(1, $statistics->summary()['total']);
        $this->assertSame('Fasiliti', $statistics->breakdown()['by']);
        $this->assertSame(['Hospital Sultanah Bahiyah'], array_column($statistics->breakdown()['rows'], 'label'));
    }

    public function test_national_breakdown_groups_active_nurses_by_state(): void
    {
        $this->makeNurse('K001', 'Hospital Kedah', 'Perempuan', 'MELAYU', 35);

        $rows = collect((new NursingStatistics($this->admin))->breakdown()['rows'])->keyBy('label');

        $this->assertSame(1, $rows['Kedah']['total']);
        $this->assertSame(1, $rows['Kedah']['jururawat']);
        $this->assertArrayHasKey('W.P. Kuala Lumpur', $rows->all());
    }

    /**
     * @param  array{groups: list<array{rows: list<array{label: string, cells: array<string, int>}>}>}  $result
     * @return array<string, int>
     */
    private function gradeRow(array $result, string $gradeName): array
    {
        foreach ($result['groups'] as $group) {
            foreach ($group['rows'] as $row) {
                if ($row['label'] === $gradeName) {
                    return $row['cells'];
                }
            }
        }

        $this->fail("Gred {$gradeName} tiada dalam jadual.");
    }

    private function makeNurse(string $staffNo, string $name, string $gender, ?string $raceCode, int $age, string $status = 'aktif'): Nurse
    {
        return Nurse::query()->create([
            'staff_no' => $staffNo,
            'name' => $name,
            'gender' => $gender,
            'race_id' => $raceCode ? Race::query()->where('code', $raceCode)->value('id') : null,
            'date_of_birth' => now()->subYears($age)->subMonths(2)->toDateString(),
            'grade_id' => NursingGradeCatalog::grade('JURURAWAT', 'U9-U42')->id,
            'facility_id' => $this->kedahHospital->id,
            'current_status' => $status,
        ]);
    }

    private function qualify(Nurse $nurse, string $levelCode, ?int $specializationId = null, ?string $field = null): void
    {
        $level = QualificationLevel::query()->where('code', $levelCode)->firstOrFail();

        NurseQualification::query()->create([
            'nurse_id' => $nurse->id,
            'kind' => NurseQualification::KIND_IKHTISAS,
            'qualification_level_id' => $level->id,
            'specialization_id' => $specializationId,
            'name' => $level->name,
            'field' => $field,
            'qualified_at' => '2020-06-30',
        ]);
    }
}
