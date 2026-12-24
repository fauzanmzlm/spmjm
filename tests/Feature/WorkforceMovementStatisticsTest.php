<?php

namespace Tests\Feature;

use App\Filament\Pages\Statistik;
use App\Livewire\Statistik\Ahk1Table;
use App\Livewire\Statistik\GainLostTable;
use App\Models\Facility;
use App\Models\Nurse;
use App\Models\NursePlacement;
use App\Models\NurseSeparation;
use App\Models\User;
use App\Models\Ward;
use App\Support\NursingGradeCatalog;
use App\Support\RecordNurseDeath;
use App\Support\WorkforceMovementStatistics;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WorkforceMovementStatisticsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kedahHr;

    private Facility $kedahHospital;

    private Facility $kualaLumpurHospital;

    private int $staffCounter = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->travelTo('2026-10-20 12:00:00');

        $this->admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();
        $this->kedahHr = User::query()->where('email', 'hr.kedah@profiling.demo')->firstOrFail();
        $this->kedahHospital = Facility::query()->where('code', 'HSB')->firstOrFail();
        $this->kualaLumpurHospital = Facility::query()->where('code', 'HKL')->firstOrFail();
    }

    public function test_ahk1_counts_separations_and_deaths_of_the_month_by_grade_and_reason(): void
    {
        $this->separate($this->makeNurse($this->kedahHospital, 'U7'), 'bersara_wajib', '2026-10-01');
        $this->separate($this->makeNurse($this->kedahHospital, 'U7'), 'bersara_pilihan', '2026-10-05');
        $this->separate($this->makeNurse($this->kedahHospital, 'U7'), 'bersara_wajib', '2026-09-30');
        RecordNurseDeath::handle($this->makeNurse($this->kedahHospital, 'U5'), '2026-10-10', 'Ujian');

        $statistics = new WorkforceMovementStatistics($this->admin, '2026-10');
        $result = $statistics->ahk1();
        $u7 = $this->row($result, 'Jururawat U7 (U36)');

        $this->assertSame(1, $u7['bersara_wajib']);
        $this->assertSame(1, $u7['bersara_pilihan']);
        $this->assertSame(2, $u7['jumlah']);
        $this->assertSame(1, $this->row($result, 'Jururawat U5 (U29)')['meninggal_dunia']);
        $this->assertSame(3, $result['total']['jumlah']);
        $this->assertCount(3, $statistics->ahk1Rows());
    }

    public function test_ahk1_only_counts_leavers_in_the_state_users_region(): void
    {
        $this->separate($this->makeNurse($this->kedahHospital, 'U7'), 'letak_jawatan', '2026-10-01');
        $this->separate($this->makeNurse($this->kualaLumpurHospital, 'U7'), 'letak_jawatan', '2026-10-01');

        $this->assertSame(1, (new WorkforceMovementStatistics($this->kedahHr, '2026-10'))->ahk1()['total']['jumlah']);
        $this->assertSame(2, (new WorkforceMovementStatistics($this->admin, '2026-10'))->ahk1()['total']['jumlah']);
    }

    public function test_gain_lost_lists_promotions_appointments_transfers_and_retirements_for_a_state(): void
    {
        $promoted = $this->makeNurse($this->kedahHospital, 'U5');
        $this->actingAs($this->admin);
        $promoted->update(['grade_id' => NursingGradeCatalog::grade('JURURAWAT', 'U6')->id]);

        $this->makeNurse($this->kedahHospital, 'U5', appointedAt: '2026-10-02');
        $this->separate($this->makeNurse($this->kedahHospital, 'U7'), 'bersara_wajib', '2026-10-01');

        $arriving = $this->makeNurse($this->kedahHospital, 'U5');
        $this->place($arriving, $this->kualaLumpurHospital, '2025-01-01');
        $this->place($arriving, $this->kedahHospital, '2026-10-03');

        $leaving = $this->makeNurse($this->kualaLumpurHospital, 'U5');
        $this->place($leaving, $this->kedahHospital, '2024-01-01');
        $this->place($leaving, $this->kualaLumpurHospital, '2026-10-04');

        $result = (new WorkforceMovementStatistics($this->kedahHr, '2026-10'))->gainLost();

        $this->assertSame(1, $result['counts']['naik_pangkat']);
        $this->assertSame(1, $result['counts']['baru']);
        $this->assertSame(1, $result['counts']['masuk']);
        $this->assertSame(1, $result['counts']['bersara']);
        $this->assertSame(1, $result['counts']['keluar']);
        $this->assertSame(2, $result['gains']);
        $this->assertSame(2, $result['losses']);
        $this->assertContains('Ke Hospital Kuala Lumpur', array_column($result['rows'], 'place'));
    }

    public function test_national_view_reports_no_transfers_between_its_own_facilities(): void
    {
        $nurse = $this->makeNurse($this->kedahHospital, 'U5');
        $this->place($nurse, $this->kualaLumpurHospital, '2025-01-01');
        $this->place($nurse, $this->kedahHospital, '2026-10-03');

        $counts = (new WorkforceMovementStatistics($this->admin, '2026-10'))->gainLost()['counts'];

        $this->assertSame(0, $counts['masuk'] + $counts['keluar']);
    }

    public function test_statistik_shows_monthly_reports_to_hr_but_not_to_matrons(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->separate($this->makeNurse($this->kedahHospital, 'U7'), 'bersara_wajib', '2026-10-01');

        Livewire::actingAs($this->admin)
            ->test(Statistik::class)
            ->call('setReport', 'ahk1')
            ->assertSee('BKJ-BOR-AHK 1')
            ->assertSee('Bersara Wajib')
            ->assertSee('Jururawat Ujian 1')
            ->assertSee('Carian')
            ->assertSee('Tapisan')
            ->assertSee('Senarai Nama')
            ->set('month', '2026-09')
            ->assertDontSee('Jururawat Ujian 1')
            ->set('month', 'bukan-bulan')
            ->assertSet('month', '2026-10')
            ->call('setReport', 'gainlost')
            ->assertSee('Pertambahan')
            ->assertSee('Jururawat Ujian 1')
            ->assertSee('Carian')
            ->assertSee('Tapisan');

        Livewire::actingAs(User::query()->where('email', 'matron@profiling.demo')->firstOrFail())
            ->test(Statistik::class)
            ->call('setReport', 'ahk1')
            ->assertSet('report', 'ringkasan')
            ->assertDontSee('Persaraan')
            ->assertDontSee('Gain');
    }

    public function test_ahk1_search_hides_nurses_that_do_not_match(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->separate($this->makeNurse($this->kedahHospital, 'U5'), 'letak_jawatan', '2026-10-02');
        $this->separate($this->makeNurse($this->kedahHospital, 'U7'), 'bersara_wajib', '2026-10-01');

        Livewire::actingAs($this->kedahHr)
            ->test(Ahk1Table::class, ['month' => '2026-10', 'stateId' => $this->kedahHr->state_id])
            ->assertSee('Jururawat Ujian 1')
            ->assertSee('Jururawat Ujian 2')
            ->searchTable('Jururawat Ujian 1')
            ->assertSee('Jururawat Ujian 1')
            ->assertDontSee('Jururawat Ujian 2');
    }

    public function test_ahk1_reason_filter_hides_other_reasons(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->separate($this->makeNurse($this->kedahHospital, 'U5'), 'letak_jawatan', '2026-10-02');
        $this->separate($this->makeNurse($this->kedahHospital, 'U7'), 'bersara_wajib', '2026-10-01');

        Livewire::actingAs($this->kedahHr)
            ->test(Ahk1Table::class, ['month' => '2026-10', 'stateId' => $this->kedahHr->state_id])
            ->assertSee('Jururawat Ujian 1')
            ->assertSee('Jururawat Ujian 2')
            ->filterTable('reason', 'letak_jawatan')
            ->assertSee('Jururawat Ujian 1')
            ->assertDontSee('Jururawat Ujian 2');
    }

    public function test_ahk1_masks_ic_numbers_for_auditors(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $nurse = $this->makeNurse($this->kualaLumpurHospital, 'U5');
        $nurse->forceFill(['ic_no' => '900101145678'])->save();
        $this->separate($nurse, 'bersara_wajib', '2026-10-01');

        Livewire::actingAs(User::query()->where('email', 'auditor@profiling.demo')->firstOrFail())
            ->test(Ahk1Table::class, ['month' => '2026-10'])
            ->assertSee('********5678')
            ->assertDontSee('900101145678');
    }

    public function test_nurse_is_forbidden_from_ahk1_table(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::actingAs(User::query()->where('email', 'jururawat@profiling.demo')->firstOrFail())
            ->test(Ahk1Table::class, ['month' => '2026-10'])
            ->assertForbidden();
    }

    public function test_matron_is_forbidden_from_ahk1_table(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::actingAs(User::query()->where('email', 'matron@profiling.demo')->firstOrFail())
            ->test(Ahk1Table::class, ['month' => '2026-10'])
            ->assertForbidden();
    }

    public function test_gain_lost_search_hides_nurses_that_do_not_match(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->makeNurse($this->kedahHospital, 'U5', appointedAt: '2026-10-02');
        $this->separate($this->makeNurse($this->kedahHospital, 'U7'), 'bersara_wajib', '2026-10-01');

        Livewire::actingAs($this->kedahHr)
            ->test(GainLostTable::class, ['month' => '2026-10', 'stateId' => $this->kedahHr->state_id])
            ->assertSee('Jururawat Ujian 1')
            ->assertSee('Jururawat Ujian 2')
            ->searchTable('Jururawat Ujian 1')
            ->assertSee('Jururawat Ujian 1')
            ->assertDontSee('Jururawat Ujian 2');
    }

    public function test_gain_lost_movement_filter_hides_other_movements(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->makeNurse($this->kedahHospital, 'U5', appointedAt: '2026-10-02');
        $this->separate($this->makeNurse($this->kedahHospital, 'U7'), 'bersara_wajib', '2026-10-01');

        Livewire::actingAs($this->kedahHr)
            ->test(GainLostTable::class, ['month' => '2026-10', 'stateId' => $this->kedahHr->state_id])
            ->assertSee('Jururawat Ujian 1')
            ->assertSee('Jururawat Ujian 2')
            ->filterTable('movement', 'baru')
            ->assertSee('Jururawat Ujian 1')
            ->assertDontSee('Jururawat Ujian 2');
    }

    public function test_nurse_is_forbidden_from_gain_lost_table(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::actingAs(User::query()->where('email', 'jururawat@profiling.demo')->firstOrFail())
            ->test(GainLostTable::class, ['month' => '2026-10'])
            ->assertForbidden();
    }

    public function test_matron_is_forbidden_from_gain_lost_table(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::actingAs(User::query()->where('email', 'matron@profiling.demo')->firstOrFail())
            ->test(GainLostTable::class, ['month' => '2026-10'])
            ->assertForbidden();
    }

    /**
     * @param  array{groups: list<array{rows: list<array{label: string, cells: array<string, int>}>}>}  $result
     * @return array<string, int>
     */
    private function row(array $result, string $label): array
    {
        foreach ($result['groups'] as $group) {
            foreach ($group['rows'] as $row) {
                if ($row['label'] === $label) {
                    return $row['cells'];
                }
            }
        }

        $this->fail("Gred {$label} tiada dalam jadual.");
    }

    private function makeNurse(Facility $facility, string $gradeCode, ?string $appointedAt = null): Nurse
    {
        $this->staffCounter++;

        return Nurse::query()->create([
            'staff_no' => 'M'.str_pad((string) $this->staffCounter, 4, '0', STR_PAD_LEFT),
            'name' => "Jururawat Ujian {$this->staffCounter}",
            'gender' => 'Perempuan',
            'grade_id' => NursingGradeCatalog::grade('JURURAWAT', $gradeCode)->id,
            'facility_id' => $facility->id,
            'appointed_at' => $appointedAt,
            'current_status' => 'aktif',
        ]);
    }

    private function separate(Nurse $nurse, string $reason, string $effectiveOn): void
    {
        NurseSeparation::query()->create([
            'nurse_id' => $nurse->id,
            'reason' => $reason,
            'effective_on' => $effectiveOn,
            'grade_id' => $nurse->grade_id,
            'facility_id' => $nurse->facility_id,
            'previous_status' => 'aktif',
        ]);
        $nurse->forceFill(['current_status' => 'tidak_aktif'])->save();
    }

    private function place(Nurse $nurse, Facility $facility, string $startDate): void
    {
        $ward = Ward::query()->firstOrCreate(
            ['facility_id' => $facility->id, 'code' => 'UJI'],
            ['name' => 'Wad Ujian'],
        );

        NursePlacement::query()->create([
            'nurse_id' => $nurse->id,
            'facility_id' => $facility->id,
            'ward_id' => $ward->id,
            'start_date' => $startDate,
        ]);
    }
}
