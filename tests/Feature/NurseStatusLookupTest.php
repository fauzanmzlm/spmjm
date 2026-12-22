<?php

namespace Tests\Feature;

use App\Filament\Resources\Nurses\Pages\EditNurse;
use App\Models\Nurse;
use App\Models\NurseStatus;
use App\Models\User;
use App\Support\CancelNurseDeath;
use App\Support\Labels;
use App\Support\LicenseRules;
use App\Support\RecordNurseDeath;
use App\Support\RecordNurseSeparation;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NurseStatusLookupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_seeder_creates_the_seven_nurse_statuses(): void
    {
        $this->assertSame(
            ['aktif', 'tidak_aktif', 'digantung', 'meninggal', 'tatatertib', 'bersara_wajib', 'disenarai_hitam'],
            NurseStatus::query()->orderBy('sort_order')->pluck('code')->all(),
        );
        $this->assertSame('Meninggal Dunia', Labels::nurseStatus('meninggal'));
        $this->assertSame('Disenarai Hitam', Labels::nurseStatus('disenarai_hitam'));
    }

    public function test_admin_sees_nurse_status_maintenance_menu_and_seeded_rows(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Status Jururawat');

        $this->actingAs($admin)
            ->get('/admin/nurse-statuses')
            ->assertOk()
            ->assertSee('Aktif')
            ->assertSee('Tatatertib')
            ->assertSee('Bersara Wajib')
            ->assertSee('Disenarai Hitam');
    }

    public function test_nurse_cannot_open_nurse_status_maintenance(): void
    {
        $nurse = User::query()->where('email', 'jururawat@profiling.demo')->firstOrFail();

        $this->actingAs($nurse)
            ->get('/admin/nurse-statuses')
            ->assertForbidden();
    }

    public function test_nurse_profile_form_lists_lookup_statuses_except_meninggal(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->firstOrFail();
        $nurse = Nurse::query()->where('staff_no', 'N001')->firstOrFail();

        Livewire::actingAs($hr)
            ->test(EditNurse::class, ['record' => $nurse->getRouteKey()])
            ->assertSee('Tatatertib')
            ->assertSee('Bersara Wajib')
            ->assertSee('Disenarai Hitam')
            ->assertDontSee('Meninggal Dunia');
    }

    public function test_compulsory_retirement_sets_bersara_wajib_status(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();
        $nurse = Nurse::query()->where('staff_no', 'N001')->firstOrFail();

        RecordNurseSeparation::handle($nurse, $admin, 'bersara_wajib', now()->toDateString());

        $this->assertSame('bersara_wajib', $nurse->fresh()->current_status);
        $this->assertSame('Bersara Wajib', $nurse->fresh()->statusLabel());
    }

    public function test_other_separation_reasons_still_mark_the_nurse_inactive(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();
        $nurse = Nurse::query()->where('staff_no', 'N001')->firstOrFail();

        RecordNurseSeparation::handle($nurse, $admin, 'letak_jawatan', now()->toDateString());

        $this->assertSame('tidak_aktif', $nurse->fresh()->current_status);
    }

    public function test_death_and_cancel_restore_the_previous_lookup_status(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();
        $nurse = Nurse::query()->where('staff_no', 'N001')->firstOrFail();
        $nurse->forceFill(['current_status' => 'tatatertib'])->save();

        RecordNurseDeath::handle($nurse, '2026-12-18', 'Ujian');

        $this->assertSame('meninggal', $nurse->fresh()->current_status);
        $this->assertFalse($nurse->fresh(['licenses.licenseType'])->canPractice());

        CancelNurseDeath::handle($nurse->fresh(), $admin, 'Tersilap rekod');

        $this->assertSame('tatatertib', $nurse->fresh()->current_status);
    }

    public function test_only_aktif_nurses_without_disciplinary_flag_can_practice(): void
    {
        $nurse = Nurse::query()->where('staff_no', 'N001')->firstOrFail();
        $nurse->load(['licenses.licenseType']);

        $this->assertTrue(LicenseRules::canPractice($nurse));

        $nurse->forceFill(['current_status' => 'tatatertib'])->save();

        $this->assertFalse(LicenseRules::canPractice($nurse->fresh(['licenses.licenseType'])));
    }

    public function test_admin_can_save_a_lookup_status_on_the_nurse_form(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->firstOrFail();
        $nurse = Nurse::query()->where('staff_no', 'N001')->firstOrFail();

        Livewire::actingAs($hr)
            ->test(EditNurse::class, ['record' => $nurse->getRouteKey()])
            ->fillForm(['current_status' => 'disenarai_hitam'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('disenarai_hitam', $nurse->fresh()->current_status);
    }
}
