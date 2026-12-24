<?php

namespace Tests\Feature;

use App\Filament\Pages\Statistik;
use App\Livewire\Statistik\Ahk6Table;
use App\Livewire\Statistik\RingkasanTable;
use App\Models\Facility;
use App\Models\Nurse;
use App\Models\NurseProfessionalQualification;
use App\Models\QualificationLevel;
use App\Models\State;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StatistikPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_staff_can_open_every_report_tab(): void
    {
        $page = Livewire::actingAs($this->user('admin@profiling.demo'))->test(Statistik::class);

        $page->assertOk()
            ->assertSee('Jururawat aktif')
            ->assertSee('W.P. Kuala Lumpur')
            ->assertSee('Carian')
            ->assertSee('Mengikut negeri');
        $page->call('setReport', 'ahk5')->assertOk()->assertSee('BKJ-BOR-AHK 5')->assertSee('Jururawat U5 (U29)');
        $page->call('setReport', 'ahk7')->assertOk()->assertSee('BKJ-BOR-AHK 7')->assertSee('Penjagaan Rapi');
        $page->call('setReport', 'ahk13')->assertOk()->assertSee('BKJ-BOR-AHK 13')->assertSee('Sarjana');
        $page->call('setReport', 'ahk6')
            ->assertOk()
            ->assertSee('BKJ-BOR-AHK 6 · Senarai jururawat yang mempunyai sijil Pos Basik, Ijazah Sarjana Muda, Sarjana atau PhD.')
            ->assertSee('Aina Rahman')
            ->assertSee('Carian')
            ->assertSee('Tapisan');
    }

    public function test_ringkasan_search_hides_states_that_do_not_match(): void
    {
        $kedahHospital = Facility::query()->where('code', 'HSB')->firstOrFail();
        $aina = Nurse::query()->where('staff_no', 'N001')->firstOrFail();

        Nurse::query()->create([
            'staff_no' => 'N900',
            'name' => 'Jururawat Kedah',
            'gender' => 'Perempuan',
            'grade_id' => $aina->grade_id,
            'facility_id' => $kedahHospital->id,
            'current_status' => 'aktif',
        ]);

        Livewire::actingAs($this->user('admin@profiling.demo'))
            ->test(RingkasanTable::class)
            ->assertCanSeeTableRecords(['W.P. Kuala Lumpur', 'Kedah'])
            ->searchTable('Kuala Lumpur')
            ->assertCanSeeTableRecords(['W.P. Kuala Lumpur'])
            ->assertCanNotSeeTableRecords(['Kedah']);
    }

    public function test_ahk6_name_search_hides_nurses_that_do_not_match(): void
    {
        $aina = Nurse::query()->where('staff_no', 'N001')->firstOrFail();
        $siti = Nurse::query()->where('staff_no', 'N002')->firstOrFail();

        Livewire::actingAs($this->user('hr@profiling.demo'))
            ->test(Ahk6Table::class)
            ->assertCanSeeTableRecords([$aina, $siti])
            ->searchTable('Aina Rahman')
            ->assertCanSeeTableRecords([$aina])
            ->assertCanNotSeeTableRecords([$siti]);
    }

    public function test_ahk6_qualification_filter_hides_nurses_without_that_qualification(): void
    {
        $aina = Nurse::query()->where('staff_no', 'N001')->firstOrFail();
        $siti = Nurse::query()->where('staff_no', 'N002')->firstOrFail();
        $level = QualificationLevel::query()->where('code', 'SARJANA_MUDA')->firstOrFail();

        NurseProfessionalQualification::query()->create([
            'nurse_id' => $aina->id,
            'qualification_level_id' => $level->id,
            'name' => $level->name,
            'field' => 'Kejururawatan',
            'qualified_at' => '2020-06-30',
        ]);

        Livewire::actingAs($this->user('hr@profiling.demo'))
            ->test(Ahk6Table::class)
            ->assertCanSeeTableRecords([$aina, $siti])
            ->filterTable('qualification_level', 'SARJANA_MUDA')
            ->assertCanSeeTableRecords([$aina])
            ->assertCanNotSeeTableRecords([$siti]);
    }

    public function test_ahk6_masks_ic_numbers_for_auditors(): void
    {
        Livewire::actingAs($this->user('auditor@profiling.demo'))
            ->test(Statistik::class)
            ->call('setReport', 'ahk6')
            ->assertSee('********5678')
            ->assertDontSee('900101145678');
    }

    public function test_state_scoped_user_cannot_switch_to_another_state(): void
    {
        $kedahHr = $this->user('hr.kedah@profiling.demo');
        $johor = State::query()->where('code', 'JHR')->firstOrFail();

        Livewire::actingAs($kedahHr)
            ->test(Statistik::class)
            ->assertSet('stateId', $kedahHr->state_id)
            ->set('stateId', $johor->id)
            ->assertSet('stateId', $kedahHr->state_id);
    }

    public function test_nurse_is_forbidden_from_statistics(): void
    {
        $this->actingAs($this->user('jururawat@profiling.demo'))
            ->get('/admin/statistik')
            ->assertForbidden();
    }

    public function test_nurse_is_forbidden_from_ahk6_table(): void
    {
        Livewire::actingAs($this->user('jururawat@profiling.demo'))
            ->test(Ahk6Table::class)
            ->assertForbidden();
    }

    public function test_nurse_is_forbidden_from_ringkasan_table(): void
    {
        Livewire::actingAs($this->user('jururawat@profiling.demo'))
            ->test(RingkasanTable::class)
            ->assertForbidden();
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }
}
