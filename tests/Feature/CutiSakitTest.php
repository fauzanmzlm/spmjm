<?php

namespace Tests\Feature;

use App\Filament\Pages\CutiSakit;
use App\Models\Facility;
use App\Models\Nurse;
use App\Models\NurseSickLeave;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CutiSakitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_hr_can_search_nurse_by_ic_and_see_identity(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();

        $this->actingAs($hr)
            ->get('/admin/cuti-sakit')
            ->assertOk()
            ->assertSee('Cuti Sakit')
            ->assertSee('Carian No. KP')
            ->assertSee('Cari')
            ->assertSee('Set Semula')
            ->assertSee('Demam dan selesema')
            ->assertSee('05/01/2026')
            ->assertSee('07/01/2026')
            ->assertSee('Bil.')
            ->assertSee('Carian')
            ->assertSee('Tapisan');

        Livewire::actingAs($hr)
            ->test(CutiSakit::class)
            ->set('icNo', '900101-14-5678')
            ->call('cari')
            ->assertHasNoErrors()
            ->assertSee('Aina Rahman')
            ->assertSee('Gred Jawatan')
            ->assertSee('Status Semasa')
            ->assertSee('Aktif')
            ->assertSee('Simpan')
            ->assertSee('Tempoh (Hari)');
    }

    public function test_hr_saving_sick_leave_keeps_nurse_status_and_writes_audit(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        Livewire::actingAs($hr)
            ->test(CutiSakit::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->set('description', 'Sakit kepala')
            ->set('startedOn', '2026-01-01')
            ->set('endedOn', '2026-01-03')
            ->assertSee('3')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSet('selectedNurseId', $nurse->id)
            ->assertSet('description', null)
            ->assertSet('startedOn', null)
            ->assertSet('endedOn', null)
            ->assertSee('Sakit kepala')
            ->assertNotified('Rekod cuti sakit disimpan.');

        $record = NurseSickLeave::query()
            ->where('nurse_id', $nurse->id)
            ->where('description', 'Sakit kepala')
            ->first();

        $nurse->refresh();

        $this->assertNotNull($record);
        $this->assertSame(3, $record->duration_days);
        $this->assertSame('aktif', $nurse->current_status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'create',
            'target_type' => NurseSickLeave::class,
            'target_id' => $record->id,
        ]);

        $this->actingAs($hr)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee('Cuti Sakit')
            ->assertSee('Sakit kepala');
    }

    public function test_hr_cannot_save_sick_leave_when_end_date_is_before_start_date(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $before = NurseSickLeave::query()->where('nurse_id', $nurse->id)->count();

        Livewire::actingAs($hr)
            ->test(CutiSakit::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->set('description', 'Tarikh tidak sah')
            ->set('startedOn', '2026-01-03')
            ->set('endedOn', '2026-01-01')
            ->call('simpan')
            ->assertHasErrors([
                'endedOn' => 'Tarikh Tamat mesti pada atau selepas Tarikh Mula.',
            ]);

        $this->assertSame($before, NurseSickLeave::query()->where('nurse_id', $nurse->id)->count());
        $this->assertDatabaseMissing('nurse_sick_leaves', [
            'nurse_id' => $nurse->id,
            'description' => 'Tarikh tidak sah',
        ]);
    }

    public function test_hr_reset_clears_identity_search_and_form(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();

        Livewire::actingAs($hr)
            ->test(CutiSakit::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->assertSee('Pengesahan Identiti')
            ->set('description', 'Sakit kepala')
            ->set('startedOn', '2026-01-01')
            ->set('endedOn', '2026-01-03')
            ->call('setSemula')
            ->assertSet('icNo', '')
            ->assertSet('selectedNurseId', null)
            ->assertSet('description', null)
            ->assertSet('startedOn', null)
            ->assertSet('endedOn', null)
            ->assertDontSee('Pengesahan Identiti');
    }

    public function test_hr_can_update_and_delete_sick_leave_from_the_table(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $record = NurseSickLeave::query()->where('nurse_id', $nurse->id)->first();

        Livewire::actingAs($hr)
            ->test(CutiSakit::class)
            ->callTableAction('edit', $record, [
                'description' => 'Demam dan selesema',
                'started_on' => '2026-01-05',
                'ended_on' => '2026-01-05',
            ])
            ->assertHasNoTableActionErrors();

        $record->refresh();

        $this->assertSame(1, $record->duration_days);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'update',
            'target_type' => NurseSickLeave::class,
            'target_id' => $record->id,
        ]);

        Livewire::actingAs($hr)
            ->test(CutiSakit::class)
            ->callTableAction('delete', $record)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('nurse_sick_leaves', [
            'id' => $record->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'delete',
            'target_type' => NurseSickLeave::class,
            'target_id' => $record->id,
        ]);
    }

    public function test_auditor_can_view_sick_leave_page_but_cannot_save(): void
    {
        $auditor = User::query()->where('email', 'auditor@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $before = NurseSickLeave::query()->where('nurse_id', $nurse->id)->count();

        $this->actingAs($auditor)
            ->get('/admin/cuti-sakit')
            ->assertOk()
            ->assertSee('Cuti Sakit')
            ->assertDontSee('Simpan')
            ->assertSee('Set Semula')
            ->assertSee('********5678')
            ->assertDontSee('900101145678');

        Livewire::actingAs($auditor)
            ->test(CutiSakit::class)
            ->set('icNo', '900101145678')
            ->call('cari')
            ->assertSee('Aina Rahman')
            ->assertDontSee('Simpan')
            ->set('description', 'Cubaan juruaudit')
            ->set('startedOn', '2026-02-01')
            ->set('endedOn', '2026-02-02')
            ->call('simpan')
            ->assertForbidden();

        $this->assertSame($before, NurseSickLeave::query()->where('nurse_id', $nurse->id)->count());
        $this->assertDatabaseMissing('nurse_sick_leaves', [
            'nurse_id' => $nurse->id,
            'description' => 'Cubaan juruaudit',
        ]);
    }

    #[DataProvider('deniedSickLeaveEmails')]
    public function test_nurse_and_matron_cannot_open_sick_leave_page(string $email): void
    {
        $user = User::query()->where('email', $email)->first();

        $this->actingAs($user)
            ->get('/admin/cuti-sakit')
            ->assertForbidden();
    }

    public function test_facility_hr_does_not_see_sick_leave_outside_their_facility(): void
    {
        $hospital = Facility::query()->where('code', 'HSB')->firstOrFail();
        $facilityHr = User::factory()->create([
            'role' => 'hr',
            'facility_id' => $hospital->id,
            'state_id' => $hospital->state_id,
        ]);
        $kedahNurse = Nurse::query()->create([
            'staff_no' => 'K8001',
            'name' => 'Zaitun Kedah',
            'ic_no' => '910101025555',
            'facility_id' => $hospital->id,
            'current_status' => 'aktif',
        ]);
        $kedahLeave = NurseSickLeave::query()->create([
            'nurse_id' => $kedahNurse->id,
            'description' => 'Cuti Kedah',
            'started_on' => '2026-03-01',
            'ended_on' => '2026-03-02',
        ]);
        $klLeave = NurseSickLeave::query()->where('description', 'Demam dan selesema')->first();

        Livewire::actingAs($facilityHr)
            ->test(CutiSakit::class)
            ->assertCanSeeTableRecords([$kedahLeave])
            ->assertCanNotSeeTableRecords([$klLeave])
            ->set('icNo', '900101145678')
            ->call('cari')
            ->assertHasErrors(['icNo' => 'Jururawat dengan No. KP ini tidak dijumpai.']);
    }

    public function test_sick_leave_table_escapes_description(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        NurseSickLeave::query()->create([
            'nurse_id' => $nurse->id,
            'description' => '<script>alert(1)</script>',
            'started_on' => '2026-02-01',
            'ended_on' => '2026-02-01',
        ]);

        $this->actingAs($hr)
            ->get('/admin/cuti-sakit')
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function deniedSickLeaveEmails(): array
    {
        return [
            'nurse' => ['jururawat@profiling.demo'],
            'matron' => ['matron@profiling.demo'],
        ];
    }
}
