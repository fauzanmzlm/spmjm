<?php

namespace Tests\Feature;

use App\Filament\Pages\KualitiData;
use App\Filament\Widgets\IncompleteFacilities;
use App\Models\Facility;
use App\Models\Nurse;
use App\Models\Race;
use App\Models\State;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KualitiDataPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $raceId = Race::query()->value('id');
        Nurse::query()->update(['race_id' => $raceId]);
    }

    public function test_issue_filter_lists_only_nurses_with_that_gap(): void
    {
        $hkl = Facility::query()->where('code', 'HKL')->firstOrFail();
        $nurse = Nurse::query()->create(['staff_no' => 'Q001', 'name' => 'Tanpa Gred', 'facility_id' => $hkl->id, 'current_status' => 'aktif']);
        $aina = Nurse::query()->where('staff_no', 'N001')->firstOrFail();

        Livewire::actingAs($this->user('admin@profiling.demo'))
            ->test(KualitiData::class)
            ->call('setIssue', 'tiada_gred')
            ->assertCanSeeTableRecords([$nurse])
            ->assertCanNotSeeTableRecords([$aina]);
    }

    public function test_active_nurse_past_retirement_age_is_flagged_but_inactive_one_is_not(): void
    {
        Nurse::query()->where('staff_no', 'N001')->update(['date_of_birth' => now()->subYears(61)->toDateString()]);
        Nurse::query()->where('staff_no', 'N002')->update(['date_of_birth' => now()->subYears(61)->toDateString(), 'current_status' => 'tidak_aktif']);

        $aina = Nurse::query()->where('staff_no', 'N001')->firstOrFail();
        $siti = Nurse::query()->where('staff_no', 'N002')->firstOrFail();

        Livewire::actingAs($this->user('admin@profiling.demo'))
            ->test(KualitiData::class)
            ->call('setIssue', 'melepasi_umur_bersara')
            ->assertCanSeeTableRecords([$aina])
            ->assertCanNotSeeTableRecords([$siti]);
    }

    public function test_state_scoped_staff_only_see_gaps_in_their_state(): void
    {
        Nurse::query()->where('staff_no', 'N001')->update(['grade_id' => null]);
        $kedah = State::query()->where('code', 'KDH')->firstOrFail();
        $johor = State::query()->where('code', 'JHR')->firstOrFail();
        Facility::query()->create(['code' => 'KDH-X', 'name' => 'Klinik Kedah Belum Lengkap', 'state_id' => $kedah->id]);
        Facility::query()->create(['code' => 'JHR-X', 'name' => 'Klinik Johor Belum Lengkap', 'state_id' => $johor->id]);

        $this->actingAs($this->user('hr.kedah@profiling.demo'))
            ->get('/admin/kualiti-data')
            ->assertOk()
            ->assertSee('Klinik Kedah Belum Lengkap')
            ->assertDontSee('Klinik Johor Belum Lengkap')
            ->assertDontSee('Aina Rahman');
    }

    public function test_admin_sees_export_action_on_the_quality_table(): void
    {
        Livewire::actingAs($this->user('admin@profiling.demo'))
            ->test(KualitiData::class)
            ->assertSee('Eksport Jururawat')
            ->assertDontSee('Eksport nurse')
            ->assertSee('Bil.')
            ->mountTableAction('export')
            ->assertSee('Eksport Jururawat')
            ->assertDontSee('Eksport Nurse');
    }

    public function test_admin_sees_export_action_on_the_incomplete_facilities_table(): void
    {
        $kedah = State::query()->where('code', 'KDH')->firstOrFail();
        Facility::query()->create(['code' => 'KDH-X', 'name' => 'Klinik Kedah Belum Lengkap', 'state_id' => $kedah->id]);

        Livewire::actingAs($this->user('admin@profiling.demo'))
            ->test(IncompleteFacilities::class)
            ->assertSee('Eksport Fasiliti')
            ->mountTableAction('export')
            ->assertSee('Eksport Fasiliti')
            ->assertDontSee('Eksport Facility');
    }

    public function test_matron_does_not_see_quality_export_actions(): void
    {
        $kedah = State::query()->where('code', 'KDH')->firstOrFail();
        Facility::query()->create(['code' => 'KDH-X', 'name' => 'Klinik Kedah Belum Lengkap', 'state_id' => $kedah->id]);

        Livewire::actingAs($this->user('matron@profiling.demo'))
            ->test(KualitiData::class)
            ->assertDontSee('Eksport Jururawat');

        Livewire::actingAs($this->user('matron@profiling.demo'))
            ->test(IncompleteFacilities::class)
            ->assertDontSee('Eksport Fasiliti');
    }

    public function test_quality_tables_show_tapisan_and_togol_lajur(): void
    {
        $kedah = State::query()->where('code', 'KDH')->firstOrFail();
        Facility::query()->create(['code' => 'KDH-X', 'name' => 'Klinik Kedah Belum Lengkap', 'state_id' => $kedah->id]);

        $this->actingAs($this->user('admin@profiling.demo'))
            ->get('/admin/kualiti-data')
            ->assertOk()
            ->assertSee('Tapisan')
            ->assertSee('Togol Lajur');

        Livewire::actingAs($this->user('admin@profiling.demo'))
            ->test(KualitiData::class)
            ->assertSee('Tapisan')
            ->assertSee('Togol Lajur');

        Livewire::actingAs($this->user('admin@profiling.demo'))
            ->test(IncompleteFacilities::class)
            ->assertSee('Tapisan')
            ->assertSee('Togol Lajur');
    }

    public function test_facility_filter_lists_only_nurses_at_that_facility(): void
    {
        $hkl = Facility::query()->where('code', 'HKL')->firstOrFail();
        $other = Facility::query()->create([
            'code' => 'OTHER',
            'name' => 'Hospital Lain',
            'state_id' => $hkl->state_id,
            'type' => 'hospital',
            'sector' => 'perubatan',
        ]);
        $hklNurse = Nurse::query()->create(['staff_no' => 'Q001', 'name' => 'Tanpa Gred HKL', 'facility_id' => $hkl->id, 'current_status' => 'aktif']);
        $otherNurse = Nurse::query()->create(['staff_no' => 'Q002', 'name' => 'Tanpa Gred Lain', 'facility_id' => $other->id, 'current_status' => 'aktif']);

        Livewire::actingAs($this->user('admin@profiling.demo'))
            ->test(KualitiData::class)
            ->filterTable('facility_id', $hkl->id)
            ->assertCanSeeTableRecords([$hklNurse])
            ->assertCanNotSeeTableRecords([$otherNurse]);
    }

    public function test_missing_field_filter_lists_only_facilities_missing_that_field(): void
    {
        $kedah = State::query()->where('code', 'KDH')->firstOrFail();
        $missingType = Facility::query()->create([
            'code' => 'KDH-T',
            'name' => 'Klinik Tiada Jenis',
            'state_id' => $kedah->id,
            'type' => null,
            'sector' => 'kesihatan_awam',
        ]);
        $missingSector = Facility::query()->create([
            'code' => 'KDH-S',
            'name' => 'Klinik Tiada Sektor',
            'state_id' => $kedah->id,
            'type' => 'klinik_kesihatan',
            'sector' => null,
        ]);

        Livewire::actingAs($this->user('admin@profiling.demo'))
            ->test(IncompleteFacilities::class)
            ->filterTable('missing', 'Jenis')
            ->assertCanSeeTableRecords([$missingType])
            ->assertCanNotSeeTableRecords([$missingSector]);
    }

    public function test_nurse_is_forbidden_from_the_data_quality_page(): void
    {
        $this->actingAs($this->user('jururawat@profiling.demo'))
            ->get('/admin/kualiti-data')
            ->assertForbidden();
    }

    public function test_incomplete_facility_widget_lists_only_facilities_in_the_user_state(): void
    {
        $kedah = State::query()->where('code', 'KDH')->firstOrFail();
        $johor = State::query()->where('code', 'JHR')->firstOrFail();
        $kedahFacility = Facility::query()->create(['code' => 'KDH-X', 'name' => 'Klinik Kedah Belum Lengkap', 'state_id' => $kedah->id]);
        $johorFacility = Facility::query()->create(['code' => 'JHR-X', 'name' => 'Klinik Johor Belum Lengkap', 'state_id' => $johor->id]);

        Livewire::actingAs($this->user('hr.kedah@profiling.demo'))
            ->test(IncompleteFacilities::class)
            ->assertCanSeeTableRecords([$kedahFacility])
            ->assertCanNotSeeTableRecords([$johorFacility]);
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }
}
