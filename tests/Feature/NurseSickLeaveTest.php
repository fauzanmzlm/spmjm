<?php

namespace Tests\Feature;

use App\Filament\Resources\Nurses\Pages\EditNurse;
use App\Filament\Resources\Nurses\Pages\ViewNurse;
use App\Filament\Resources\Nurses\RelationManagers\SickLeavesRelationManager;
use App\Models\Nurse;
use App\Models\NurseSickLeave;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NurseSickLeaveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_profile_shows_sick_leave_tab_columns_and_seeded_record(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($admin)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee('Cuti Sakit')
            ->assertSee('Keterangan')
            ->assertSee('Tarikh Mula')
            ->assertSee('Tarikh Tamat')
            ->assertSee('Tempoh (Hari)')
            ->assertSee('Demam dan selesema')
            ->assertSee('05/01/2026')
            ->assertSee('07/01/2026');

        Livewire::actingAs($admin)
            ->test(SickLeavesRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => ViewNurse::class,
            ])
            ->assertSeeInOrder(['Keterangan', 'Tarikh Mula', 'Tarikh Tamat', 'Tempoh (Hari)'])
            ->assertSee('Demam dan selesema')
            ->assertSee('05/01/2026')
            ->assertSee('07/01/2026')
            ->assertSee('Carian')
            ->assertSee('Tapisan')
            ->assertSee('per halaman');
    }

    public function test_sick_leave_table_search_hides_records_that_do_not_match(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $seeded = NurseSickLeave::query()->where('nurse_id', $nurse->id)->first();
        $other = NurseSickLeave::query()->create([
            'nurse_id' => $nurse->id,
            'description' => 'Sakit kepala',
            'started_on' => '2026-01-01',
            'ended_on' => '2026-01-03',
        ]);

        Livewire::actingAs($admin)
            ->test(SickLeavesRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => ViewNurse::class,
            ])
            ->assertCanSeeTableRecords([$seeded, $other])
            ->searchTable('Sakit kepala')
            ->assertCanSeeTableRecords([$other])
            ->assertCanNotSeeTableRecords([$seeded]);
    }

    public function test_nurse_own_profile_shows_sick_leave_tab_without_add_action(): void
    {
        $nurseUser = User::query()->where('email', 'jururawat@profiling.demo')->first();

        $this->actingAs($nurseUser)
            ->get('/admin/profil-saya')
            ->assertOk()
            ->assertSee('Cuti Sakit')
            ->assertSee('Keterangan')
            ->assertSee('Tarikh Mula')
            ->assertSee('Tarikh Tamat')
            ->assertSee('Tempoh (Hari)')
            ->assertSee('Demam dan selesema')
            ->assertDontSee('Tambah')
            ->assertDontSee('Cipta');
    }

    public function test_hr_can_add_sick_leave_and_duration_counts_inclusive_days(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($hr)
            ->get('/admin/jururawat/'.$nurse->id.'/edit')
            ->assertOk()
            ->assertSee('Cuti Sakit')
            ->assertSee('Cipta')
            ->assertSee('Tapisan')
            ->assertSee('Carian');

        Livewire::actingAs($hr)
            ->test(SickLeavesRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => EditNurse::class,
            ])
            ->callTableAction('create', data: [
                'description' => 'Sakit kepala',
                'started_on' => '2026-01-01',
                'ended_on' => '2026-01-03',
            ])
            ->assertHasNoTableActionErrors()
            ->assertSee('Sakit kepala')
            ->assertSee('3');

        $record = NurseSickLeave::query()
            ->where('nurse_id', $nurse->id)
            ->where('description', 'Sakit kepala')
            ->first();

        $this->assertNotNull($record);
        $this->assertSame(3, $record->duration_days);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'create',
            'target_type' => NurseSickLeave::class,
            'target_id' => $record->id,
        ]);
    }

    public function test_hr_cannot_save_sick_leave_when_end_date_is_before_start_date(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $before = NurseSickLeave::query()->where('nurse_id', $nurse->id)->count();

        Livewire::actingAs($hr)
            ->test(SickLeavesRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => EditNurse::class,
            ])
            ->callTableAction('create', data: [
                'description' => 'Tarikh tidak sah',
                'started_on' => '2026-01-03',
                'ended_on' => '2026-01-01',
            ])
            ->assertHasTableActionErrors([
                'ended_on' => 'Tarikh Tamat mesti pada atau selepas Tarikh Mula.',
            ]);

        $this->assertSame($before, NurseSickLeave::query()->where('nurse_id', $nurse->id)->count());
        $this->assertDatabaseMissing('nurse_sick_leaves', [
            'nurse_id' => $nurse->id,
            'description' => 'Tarikh tidak sah',
        ]);
    }

    public function test_auditor_cannot_open_nurse_edit_form(): void
    {
        $auditor = User::query()->where('email', 'auditor@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($auditor)
            ->get('/admin/jururawat/'.$nurse->id.'/edit')
            ->assertForbidden();
    }

    public function test_hr_update_recalculates_sick_leave_duration(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $record = NurseSickLeave::query()->where('nurse_id', $nurse->id)->first();

        Livewire::actingAs($hr)
            ->test(SickLeavesRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => EditNurse::class,
            ])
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
    }

    public function test_profile_escapes_sick_leave_description(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        NurseSickLeave::query()->create([
            'nurse_id' => $nurse->id,
            'description' => '<script>alert(1)</script>',
            'started_on' => '2026-02-01',
            'ended_on' => '2026-02-01',
        ]);

        $this->actingAs($admin)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
