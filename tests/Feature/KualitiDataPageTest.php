<?php

namespace Tests\Feature;

use App\Filament\Pages\KualitiData;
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
        Nurse::query()->create(['staff_no' => 'Q001', 'name' => 'Tanpa Gred', 'facility_id' => $hkl->id, 'current_status' => 'aktif']);

        Livewire::actingAs($this->user('admin@profiling.demo'))
            ->test(KualitiData::class)
            ->call('setIssue', 'tiada_gred')
            ->assertSee('Tanpa Gred')
            ->assertDontSee('Aina Rahman');
    }

    public function test_active_nurse_past_retirement_age_is_flagged_but_inactive_one_is_not(): void
    {
        Nurse::query()->where('staff_no', 'N001')->update(['date_of_birth' => now()->subYears(61)->toDateString()]);
        Nurse::query()->where('staff_no', 'N002')->update(['date_of_birth' => now()->subYears(61)->toDateString(), 'current_status' => 'tidak_aktif']);

        Livewire::actingAs($this->user('admin@profiling.demo'))
            ->test(KualitiData::class)
            ->call('setIssue', 'melepasi_umur_bersara')
            ->assertSee('Aina Rahman')
            ->assertDontSee('Siti Aminah');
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

    public function test_nurse_is_forbidden_from_the_data_quality_page(): void
    {
        $this->actingAs($this->user('jururawat@profiling.demo'))
            ->get('/admin/kualiti-data')
            ->assertForbidden();
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }
}
