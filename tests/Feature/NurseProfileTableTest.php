<?php

namespace Tests\Feature;

use App\Filament\Resources\Nurses\Pages\ViewNurse;
use App\Filament\Resources\Nurses\RelationManagers\ApcLicensesRelationManager;
use App\Livewire\Nurses\TrainingTranscriptTable;
use App\Models\ApcType;
use App\Models\LicenseType;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\TrainingTranscriptItem;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NurseProfileTableTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_nurse_profile_tables_show_search_input(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($admin)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee('Carian')
            ->assertSee('Tapisan')
            ->assertSee('per halaman')
            ->assertSee('Diploma Kejururawatan')
            ->assertSee('APC-1001')
            ->assertSee('HS-Anatomy, Physiology & Biochemistry')
            ->assertSee('Penjagaan Rapi')
            ->assertSee('Pengurusan ventilator');
    }

    public function test_apc_table_search_hides_records_that_do_not_match(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $older = $this->createApcLicense($nurse, 'APC-1999', 2024);

        Livewire::actingAs($admin)
            ->test(ApcLicensesRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => ViewNurse::class,
            ])
            ->assertCanSeeTableRecords([$older, $nurse->apcLicenses()->where('license_no', 'APC-1001')->first()])
            ->searchTable('APC-1999')
            ->assertCanSeeTableRecords([$older])
            ->assertCanNotSeeTableRecords($nurse->apcLicenses()->where('license_no', 'APC-1001')->get());
    }

    public function test_apc_table_sorts_by_year_descending_then_ascending(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $older = $this->createApcLicense($nurse, 'APC-1999', 2024);
        $current = $nurse->apcLicenses()->where('license_no', 'APC-1001')->first();

        Livewire::actingAs($admin)
            ->test(ApcLicensesRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => ViewNurse::class,
            ])
            ->assertCanSeeTableRecords([$current, $older], inOrder: true)
            ->sortTable('year')
            ->assertCanSeeTableRecords([$older, $current], inOrder: true);
    }

    public function test_apc_table_filter_hides_records_that_do_not_match(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $older = $this->createApcLicense($nurse, 'APC-1999', 2024);
        $current = $nurse->apcLicenses()->where('license_no', 'APC-1001')->first();

        Livewire::actingAs($admin)
            ->test(ApcLicensesRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => ViewNurse::class,
            ])
            ->assertCanSeeTableRecords([$older, $current])
            ->filterTable('status', 'luput')
            ->assertCanSeeTableRecords([$older])
            ->assertCanNotSeeTableRecords([$current]);
    }

    public function test_tpc_license_is_excluded_from_apc_table(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N003')->first();
        $tpc = $nurse->licenses()->where('license_no', 'TPC-2001')->first();

        Livewire::actingAs($admin)
            ->test(ApcLicensesRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => ViewNurse::class,
            ])
            ->assertCanNotSeeTableRecords([$tpc])
            ->assertSee('Tiada rekod APC.');
    }

    public function test_transcript_search_hides_items_that_do_not_match(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $anatomy = TrainingTranscriptItem::query()->where('name', 'HS-Anatomy, Physiology & Biochemistry')->first();
        $management = TrainingTranscriptItem::query()->where('name', 'Amali - Management')->first();

        Livewire::actingAs($admin)
            ->test(TrainingTranscriptTable::class, [
                'nurseId' => $nurse->id,
            ])
            ->assertCanSeeTableRecords([$anatomy])
            ->assertCanNotSeeTableRecords([$management])
            ->searchTable('HS-Anatomy')
            ->assertCanSeeTableRecords([$anatomy])
            ->assertCanNotSeeTableRecords([$management]);
    }

    public function test_transcript_group_filter_hides_items_outside_the_group(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $anatomy = TrainingTranscriptItem::query()->where('name', 'HS-Anatomy, Physiology & Biochemistry')->first();
        $management = TrainingTranscriptItem::query()->where('name', 'Amali - Management')->first();

        Livewire::actingAs($admin)
            ->test(TrainingTranscriptTable::class, [
                'nurseId' => $nurse->id,
            ])
            ->filterTable('group', 'amali')
            ->searchTable('Amali - Management')
            ->assertCanSeeTableRecords([$management])
            ->assertCanNotSeeTableRecords([$anatomy]);
    }

    public function test_nurse_cannot_open_another_nurse_transcript_table(): void
    {
        $nurseUser = User::query()->where('email', 'jururawat@profiling.demo')->first();
        $other = Nurse::query()->where('staff_no', 'N002')->first();

        Livewire::actingAs($nurseUser)
            ->test(TrainingTranscriptTable::class, [
                'nurseId' => $other->id,
            ])
            ->assertForbidden();
    }

    public function test_nurse_cannot_calculate_transcript_hours(): void
    {
        $nurseUser = User::query()->where('email', 'jururawat@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        Livewire::actingAs($nurseUser)
            ->test(TrainingTranscriptTable::class, [
                'nurseId' => $nurse->id,
                'editable' => true,
            ])
            ->call('kiraTranskrip')
            ->assertForbidden();
    }

    private function createApcLicense(Nurse $nurse, string $licenseNo, int $year): NurseLicense
    {
        return NurseLicense::query()->create([
            'nurse_id' => $nurse->id,
            'license_type_id' => LicenseType::query()->where('code', 'APC')->value('id'),
            'license_no' => $licenseNo,
            'issued_at' => sprintf('%04d-01-15', $year),
            'expires_at' => sprintf('%04d-12-31', $year),
            'status' => 'luput',
            'year' => $year,
            'practice_place' => 'Hospital Lama',
            'fax' => '03-00000000',
            'apc_type_id' => ApcType::query()->where('code', 'JB')->value('id'),
            'cpd_points' => 10,
        ]);
    }
}
