<?php

namespace Tests\Feature;

use App\Filament\Pages\MeninggalDunia;
use App\Filament\Resources\Nurses\Pages\EditNurse;
use App\Models\AuditLog;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\NurseSickLeave;
use App\Models\User;
use App\Support\CancelNurseDeath;
use App\Support\LicenseRules;
use App\Support\RecordNurseDeath;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class MeninggalDuniaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->travelTo('2026-12-20 12:00:00');
    }

    public function test_hr_can_search_nurse_by_ic_and_see_identity(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();

        $this->actingAs($hr)
            ->get('/admin/meninggal-dunia')
            ->assertOk()
            ->assertSee('Meninggal Dunia')
            ->assertSee('Carian No. KP')
            ->assertSee('Menunggu Pengesahan')
            ->assertSee('Rekod Disahkan')
            ->assertSee('Meninggal Bulan Ini')
            ->assertSee('Semakan JPN Terakhir')
            ->assertSee('Carian')
            ->assertSee('Set Semula')
            ->assertSee('Bil.')
            ->assertSee('Semak JPN Sekarang')
            ->assertSee('Import')
            ->assertSee('Muat Turun Templat')
            ->assertSee('Eksport Rekod')
            ->assertSee('Tiada rekod meninggal dunia.');

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101-14-5678')
            ->call('cari')
            ->assertHasNoErrors()
            ->assertSee('Aina Rahman')
            ->assertSee('Gred Jawatan')
            ->assertSee('Status Semasa')
            ->assertSee('Aktif');
    }

    public function test_hr_reset_clears_identity_search(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->assertSee('Pengesahan Identiti')
            ->assertSee('Aina Rahman')
            ->call('setSemula')
            ->assertSet('icNo', '')
            ->assertSet('selectedNurseId', null)
            ->assertSet('diedOn', null)
            ->assertSet('deathNotes', null)
            ->assertDontSee('Pengesahan Identiti')
            ->assertHasNoErrors();
    }

    public function test_hr_search_shows_error_when_ic_is_unknown(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '000000000000')
            ->call('cari')
            ->assertHasErrors(['icNo' => 'Jururawat dengan No. KP ini tidak dijumpai.'])
            ->assertDontSee('Aina Rahman');
    }

    public function test_hr_recording_death_updates_status_license_practice_and_login(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $nurseUser = User::query()->where('email', 'jururawat@profiling.demo')->first();
        $license = NurseLicense::query()->where('license_no', 'APC-1001')->first();
        $sickLeaveCount = NurseSickLeave::query()->where('nurse_id', $nurse->id)->count();

        $this->assertTrue($nurse->canPractice());
        $this->assertTrue($nurseUser->is_active);

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->set('diedOn', '2026-12-18')
            ->set('deathNotes', 'Meninggal di hospital')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSee('Meninggal Dunia')
            ->assertSee('Meninggal di hospital')
            ->assertCanSeeTableRecords([$nurse]);

        $nurse->refresh();
        $license->refresh();
        $nurseUser->refresh();

        $this->assertSame('meninggal', $nurse->current_status);
        $this->assertSame('2026-12-18', $nurse->died_on?->toDateString());
        $this->assertSame('Meninggal di hospital', $nurse->death_notes);
        $this->assertSame('luput', $license->status);
        $this->assertFalse($nurse->canPractice());
        $this->assertFalse(LicenseRules::canPractice($nurse->fresh(['licenses.licenseType'])));
        $this->assertFalse($nurseUser->is_active);
        $this->assertFalse($nurseUser->canAccessPanel(Filament::getPanel('admin')));
        $this->assertSame($sickLeaveCount, NurseSickLeave::query()->where('nurse_id', $nurse->id)->count());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'update',
            'target_type' => Nurse::class,
            'target_id' => $nurse->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'update',
            'target_type' => NurseLicense::class,
            'target_id' => $license->id,
        ]);

        $this->actingAs($hr)
            ->get('/admin/meninggal-dunia')
            ->assertOk()
            ->assertSee('Carian')
            ->assertSee('Bil.')
            ->assertSee('per halaman')
            ->assertSee('Aina Rahman')
            ->assertSee('18/12/2026')
            ->assertSee('Meninggal di hospital');

        $this->actingAs($hr)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee('Meninggal Dunia')
            ->assertSee('18/12/2026')
            ->assertSee('Meninggal di hospital')
            ->assertSee('Tidak boleh amal')
            ->assertSee('Cuti Sakit')
            ->assertSee('Demam dan selesema');

        $this->actingAs($nurseUser)
            ->get('/admin/profil-saya')
            ->assertForbidden();
    }

    public function test_hr_recording_death_expires_active_tpc_license(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N003')->first();
        $license = NurseLicense::query()->where('license_no', 'TPC-2001')->first();

        $this->assertSame('aktif', $license->status);

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', 'P9988776')
            ->call('cari')
            ->set('diedOn', '2026-12-19')
            ->set('deathNotes', 'Kematian direkodkan')
            ->call('simpan')
            ->assertHasNoErrors();

        $license->refresh();
        $nurse->refresh();

        $this->assertSame('luput', $license->status);
        $this->assertSame('meninggal', $nurse->current_status);
        $this->assertFalse($nurse->canPractice());
    }

    public function test_hr_can_update_death_date_and_notes_without_changing_other_effects(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $license = NurseLicense::query()->where('license_no', 'APC-1001')->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->set('diedOn', '2026-12-18')
            ->set('deathNotes', 'Catatan asal')
            ->call('simpan')
            ->assertHasNoErrors();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->assertSee('Catatan asal')
            ->set('diedOn', '2026-12-17')
            ->set('deathNotes', 'Catatan dikemaskini')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSee('Catatan dikemaskini');

        $nurse->refresh();
        $license->refresh();

        $this->assertSame('meninggal', $nurse->current_status);
        $this->assertSame('2026-12-17', $nurse->died_on?->toDateString());
        $this->assertSame('Catatan dikemaskini', $nurse->death_notes);
        $this->assertSame('luput', $license->status);
    }

    public function test_hr_cannot_save_death_record_without_required_fields(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->set('diedOn', null)
            ->set('deathNotes', null)
            ->call('simpan')
            ->assertHasErrors([
                'diedOn' => 'Tarikh Meninggal wajib diisi.',
                'deathNotes' => 'Keterangan wajib diisi.',
            ]);

        $nurse->refresh();

        $this->assertSame('aktif', $nurse->current_status);
        $this->assertNull($nurse->died_on);
    }

    public function test_auditor_can_view_death_page_but_cannot_save(): void
    {
        $auditor = User::query()->where('email', 'auditor@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($auditor)
            ->get('/admin/meninggal-dunia')
            ->assertOk()
            ->assertSee('Meninggal Dunia')
            ->assertDontSee('Simpan')
            ->assertSee('Set Semula')
            ->assertDontSee('Semak JPN Sekarang')
            ->assertDontSee('Import')
            ->assertSee('Eksport Rekod');

        Livewire::actingAs($auditor)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->assertSee('Aina Rahman')
            ->assertDontSee('Simpan')
            ->set('diedOn', '2026-12-18')
            ->set('deathNotes', 'Cubaan juruaudit')
            ->call('simpan')
            ->assertForbidden();

        $nurse->refresh();

        $this->assertSame('aktif', $nurse->current_status);
        $this->assertNull($nurse->died_on);
    }

    public function test_auditor_sees_masked_identity_number_on_death_table(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $auditor = User::query()->where('email', 'auditor@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->set('diedOn', '2026-12-18')
            ->set('deathNotes', 'Meninggal di hospital')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->actingAs($auditor)
            ->get('/admin/meninggal-dunia')
            ->assertOk()
            ->assertSee('Aina Rahman')
            ->assertSee('********5678')
            ->assertDontSee('900101145678');

        Livewire::actingAs($auditor)
            ->test(MeninggalDunia::class)
            ->assertCanSeeTableRecords([$nurse])
            ->assertSee('********5678')
            ->assertDontSee('900101145678');
    }

    public function test_hr_can_select_deceased_nurse_from_the_table(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->set('diedOn', '2026-12-18')
            ->set('deathNotes', 'Catatan asal')
            ->call('simpan')
            ->assertHasNoErrors();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->callTableAction('pilih', $nurse)
            ->assertSet('selectedNurseId', $nurse->id)
            ->assertSee('Catatan asal')
            ->assertSee('Pengesahan Identiti');
    }

    public function test_death_table_search_hides_records_that_do_not_match(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $first = Nurse::query()->where('staff_no', 'N001')->first();
        $second = Nurse::query()->where('staff_no', 'N002')->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->set('diedOn', '2026-12-18')
            ->set('deathNotes', 'Meninggal di hospital')
            ->call('simpan')
            ->assertHasNoErrors();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '880202105432')
            ->call('cari')
            ->set('diedOn', '2026-12-17')
            ->set('deathNotes', 'Catatan kedua')
            ->call('simpan')
            ->assertHasNoErrors();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->assertCanSeeTableRecords([$first, $second])
            ->searchTable('Aina Rahman')
            ->assertCanSeeTableRecords([$first])
            ->assertCanNotSeeTableRecords([$second]);
    }

    public function test_confirmed_table_filters_by_grade(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $first = Nurse::query()->where('staff_no', 'N001')->first();
        $second = Nurse::query()->where('staff_no', 'N002')->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->set('diedOn', '2026-12-18')
            ->set('deathNotes', 'Meninggal di hospital')
            ->call('simpan')
            ->assertHasNoErrors();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '880202105432')
            ->call('cari')
            ->set('diedOn', '2026-12-17')
            ->set('deathNotes', 'Catatan kedua')
            ->call('simpan')
            ->assertHasNoErrors();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->assertCanSeeTableRecords([$first, $second])
            ->filterTable('grade_id', $first->grade_id)
            ->assertCanSeeTableRecords([$first])
            ->assertCanNotSeeTableRecords([$second]);
    }

    public function test_confirmed_table_filters_by_death_date_range(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $first = Nurse::query()->where('staff_no', 'N001')->first();
        $second = Nurse::query()->where('staff_no', 'N002')->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->set('diedOn', '2026-12-18')
            ->set('deathNotes', 'Meninggal di hospital')
            ->call('simpan')
            ->assertHasNoErrors();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '880202105432')
            ->call('cari')
            ->set('diedOn', '2026-12-17')
            ->set('deathNotes', 'Catatan kedua')
            ->call('simpan')
            ->assertHasNoErrors();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->filterTable('died_on', [
                'dari' => '2026-12-18',
                'hingga' => '2026-12-18',
            ])
            ->assertCanSeeTableRecords([$first])
            ->assertCanNotSeeTableRecords([$second]);
    }

    #[DataProvider('deniedDeathRecordEmails')]
    public function test_nurse_and_matron_cannot_open_death_page(string $email): void
    {
        $user = User::query()->where('email', $email)->first();

        $this->actingAs($user)
            ->get('/admin/meninggal-dunia')
            ->assertForbidden();
    }

    public function test_deceased_nurse_status_is_locked_on_profile_form(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->set('diedOn', '2026-12-18')
            ->set('deathNotes', 'Meninggal di hospital')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->actingAs($hr)
            ->get('/admin/jururawat/'.$nurse->id.'/edit')
            ->assertOk()
            ->assertSee('Meninggal Dunia')
            ->assertSee('Cuti Sakit');

        Livewire::actingAs($hr)
            ->test(EditNurse::class, ['record' => $nurse->getRouteKey()])
            ->fillForm(['current_status' => 'aktif'])
            ->call('save')
            ->assertHasFormErrors(['current_status']);

        Livewire::actingAs($hr)
            ->test(EditNurse::class, ['record' => $nurse->getRouteKey()])
            ->fillForm(['phone' => '0110001111'])
            ->call('save')
            ->assertHasNoFormErrors();

        $nurse->refresh();

        $this->assertSame('meninggal', $nurse->current_status);
        $this->assertSame('0110001111', $nurse->phone);
    }

    public function test_hr_sees_cancel_death_button_for_deceased_nurse(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->set('diedOn', '2026-12-18')
            ->set('deathNotes', 'Meninggal di hospital')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSee('Batalkan Kematian')
            ->assertSee("mountAction('batalkanKematian')", false);
    }

    public function test_hr_cancel_death_from_identity_card_restores_status_license_and_login(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $nurseUser = User::query()->where('email', 'jururawat@profiling.demo')->first();
        $license = NurseLicense::query()->where('license_no', 'APC-1001')->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->set('diedOn', '2026-12-18')
            ->set('deathNotes', 'Meninggal di hospital')
            ->call('simpan')
            ->assertHasNoErrors()
            ->callAction('batalkanKematian', [
                'cancel_reason' => 'Tersilap rekod',
            ])
            ->assertHasNoErrors()
            ->assertSet('selectedNurseId', null)
            ->assertDontSee('Pengesahan Identiti')
            ->assertCanNotSeeTableRecords([$nurse]);

        $nurse->refresh();
        $license->refresh();
        $nurseUser->refresh();

        $this->assertSame('aktif', $nurse->current_status);
        $this->assertNull($nurse->died_on);
        $this->assertNull($nurse->death_notes);
        $this->assertNull($nurse->death_snapshot);
        $this->assertSame('aktif', $license->status);
        $this->assertTrue($nurseUser->is_active);
        $this->assertTrue($nurse->fresh(['licenses.licenseType'])->canPractice());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'update',
            'target_type' => Nurse::class,
            'target_id' => $nurse->id,
        ]);
    }

    public function test_hr_cancel_death_from_confirmed_table_restores_record(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $license = NurseLicense::query()->where('license_no', 'APC-1001')->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->set('diedOn', '2026-12-18')
            ->set('deathNotes', 'Meninggal di hospital')
            ->call('simpan')
            ->assertHasNoErrors();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->callTableAction('batalkanKematianRekod', $nurse, [
                'cancel_reason' => 'Rekod berganda',
            ])
            ->assertHasNoErrors()
            ->assertCanNotSeeTableRecords([$nurse]);

        $nurse->refresh();
        $license->refresh();

        $this->assertSame('aktif', $nurse->current_status);
        $this->assertNull($nurse->died_on);
        $this->assertSame('aktif', $license->status);
    }

    public function test_cancel_death_keeps_license_and_account_that_were_already_inactive(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $nurseUser = User::query()->where('email', 'jururawat@profiling.demo')->first();
        $expiredLicense = NurseLicense::query()->where('license_no', 'APC-1004')->first();
        $activeLicense = NurseLicense::query()->where('license_no', 'APC-1001')->first();

        $expiredLicense->forceFill([
            'nurse_id' => $nurse->id,
            'status' => 'luput',
        ])->save();
        $nurseUser->forceFill(['is_active' => false])->save();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->set('diedOn', '2026-12-18')
            ->set('deathNotes', 'Meninggal di hospital')
            ->call('simpan')
            ->assertHasNoErrors()
            ->callAction('batalkanKematian', [
                'cancel_reason' => 'Semakan semula',
            ])
            ->assertHasNoErrors();

        $nurse->refresh();
        $expiredLicense->refresh();
        $activeLicense->refresh();
        $nurseUser->refresh();

        $this->assertSame('aktif', $nurse->current_status);
        $this->assertSame('luput', $expiredLicense->status);
        $this->assertSame('aktif', $activeLicense->status);
        $this->assertFalse($nurseUser->is_active);
    }

    public function test_a_death_closes_every_account_and_cancelling_reopens_only_those_it_closed(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $matron = User::query()->where('email', 'matron@profiling.demo')->first();
        $matron->update(['nurse_id' => $nurse->id]);
        $closedBefore = User::factory()->nurseUser($nurse)->create(['is_active' => false]);

        RecordNurseDeath::handle($nurse, '2026-12-18', 'Meninggal di hospital');
        $this->assertSame(0, User::query()->where('nurse_id', $nurse->id)->where('is_active', true)->count());

        CancelNurseDeath::handle($nurse->fresh(), $admin, 'Tersilap rekod');
        $this->assertSame([true, false], [$matron->fresh()->is_active, $closedBefore->fresh()->is_active]);
        $this->assertTrue(User::query()->firstWhere('email', 'jururawat@profiling.demo')->is_active);
    }

    public function test_cancel_death_restores_previous_inactive_status(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N002')->first();

        $nurse->forceFill(['current_status' => 'tidak_aktif'])->save();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '880202105432')
            ->call('cari')
            ->set('diedOn', '2026-12-18')
            ->set('deathNotes', 'Meninggal di hospital')
            ->call('simpan')
            ->assertHasNoErrors()
            ->callAction('batalkanKematian', [
                'cancel_reason' => 'Status asal tidak aktif',
            ])
            ->assertHasNoErrors();

        $this->assertSame('tidak_aktif', $nurse->fresh()->current_status);
        $this->assertNull($nurse->fresh()->died_on);
    }

    public function test_cancel_death_restores_legacy_record_from_audit_log(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $nurseUser = User::query()->where('email', 'jururawat@profiling.demo')->first();
        $license = NurseLicense::query()->where('license_no', 'APC-1001')->first();

        RecordNurseDeath::handle($nurse, '2026-12-18', 'Rekod lama');

        $nurse->forceFill(['death_snapshot' => null])->save();

        $this->assertTrue(
            AuditLog::query()
                ->where('target_type', NurseLicense::class)
                ->where('target_id', $license->id)
                ->where('meta->reason', 'meninggal')
                ->exists()
        );

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->callTableAction('batalkanKematianRekod', $nurse->fresh(), [
                'cancel_reason' => 'Rekod lama tanpa snapshot',
            ])
            ->assertHasNoErrors();

        $nurse->refresh();
        $license->refresh();
        $nurseUser->refresh();

        $this->assertSame('aktif', $nurse->current_status);
        $this->assertNull($nurse->died_on);
        $this->assertSame('aktif', $license->status);
        $this->assertTrue($nurseUser->is_active);
    }

    public function test_cancel_death_requires_reason(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->set('diedOn', '2026-12-18')
            ->set('deathNotes', 'Meninggal di hospital')
            ->call('simpan')
            ->assertHasNoErrors()
            ->callAction('batalkanKematian', [
                'cancel_reason' => '',
            ])
            ->assertHasActionErrors([
                'cancel_reason' => 'required',
            ]);

        $this->assertSame('meninggal', $nurse->fresh()->current_status);
        $this->assertSame('2026-12-18', $nurse->fresh()->died_on?->toDateString());
    }

    public function test_auditor_cannot_cancel_death_record(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $auditor = User::query()->where('email', 'auditor@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->set('diedOn', '2026-12-18')
            ->set('deathNotes', 'Meninggal di hospital')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->actingAs($auditor)
            ->get('/admin/meninggal-dunia')
            ->assertOk()
            ->assertDontSee('Batalkan Kematian');

        Livewire::actingAs($auditor)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->assertSee('Aina Rahman')
            ->assertDontSee('Batalkan Kematian')
            ->assertActionHidden('batalkanKematian')
            ->assertTableActionHidden('batalkanKematianRekod', $nurse);

        try {
            CancelNurseDeath::handle($nurse->fresh(), $auditor, 'Cubaan juruaudit');
            $this->fail('Juruaudit tidak sepatutnya boleh membatalkan rekod kematian.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertSame('meninggal', $nurse->fresh()->current_status);
    }

    public function test_cancelled_death_unlocks_profile_status(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->set('diedOn', '2026-12-18')
            ->set('deathNotes', 'Meninggal di hospital')
            ->call('simpan')
            ->assertHasNoErrors()
            ->callAction('batalkanKematian', [
                'cancel_reason' => 'Tersilap rekod',
            ])
            ->assertHasNoErrors();

        Livewire::actingAs($hr)
            ->test(EditNurse::class, ['record' => $nurse->getRouteKey()])
            ->fillForm(['current_status' => 'tidak_aktif'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('tidak_aktif', $nurse->fresh()->current_status);
    }

    public function test_profile_escapes_death_notes(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N002')->first();

        Livewire::actingAs($admin)
            ->test(MeninggalDunia::class)
            ->set('icNo', '880202105432')
            ->call('cari')
            ->set('diedOn', '2026-12-18')
            ->set('deathNotes', '<script>alert(1)</script>')
            ->call('simpan')
            ->assertHasNoErrors();

        $this->actingAs($admin)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->actingAs($admin)
            ->get('/admin/meninggal-dunia')
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function deniedDeathRecordEmails(): array
    {
        return [
            'nurse' => ['jururawat@profiling.demo'],
            'matron' => ['matron@profiling.demo'],
        ];
    }
}
