<?php

namespace Tests\Feature;

use App\Filament\Resources\Nurses\Pages\EditNurse;
use App\Filament\Resources\Nurses\Pages\ViewNurse;
use App\Filament\Resources\Nurses\RelationManagers\CpdRecordsRelationManager;
use App\Models\Nurse;
use App\Models\NurseCpdRecord;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MyCpdSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->travelTo('2026-12-22 12:00:00');
    }

    public function test_hr_sees_read_only_cpd_tab_without_create_or_edit(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        Livewire::actingAs($hr)
            ->test(CpdRecordsRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => EditNurse::class,
            ])
            ->assertSee('Rekod latihan dan mata CPD yang diambil daripada myCPD.')
            ->assertSee('BLS 2026')
            ->assertSee('Latihan')
            ->assertSee('Jenis')
            ->assertSee('Jam')
            ->assertSee('Luput')
            ->assertSee('Status')
            ->assertDontSee('Cipta')
            ->assertDontSee('Kemaskini')
            ->assertTableActionVisible('semakMyCpd');
    }

    public function test_demo_sync_stores_and_updates_records_without_changing_nurse_status(): void
    {
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $originalStatus = $nurse->current_status;

        config([
            'spmjm.mycpd.records' => [
                $this->demoRecord('Pengurusan Infeksi 2026', 4, 5),
            ],
        ]);

        $this->artisan('cpd:sync-mycpd')->assertSuccessful();

        $record = NurseCpdRecord::query()
            ->where('nurse_id', $nurse->id)
            ->where('external_id', 'MYCPD-N001-001')
            ->first();

        $this->assertNotNull($record);
        $this->assertSame('Pengurusan Infeksi 2026', $record->title);
        $this->assertSame('4.00', $record->hours);
        $this->assertSame(5, $record->points);
        $this->assertSame(NurseCpdRecord::SOURCE_MYCPD, $record->source);
        $this->assertSame('sah', $record->status);
        $this->assertSame('2026-10-01', $record->completed_at?->toDateString());
        $this->assertSame('2027-10-01', $record->expires_at?->toDateString());
        $this->assertNotNull($record->training_type_id);
        $this->assertSame($originalStatus, $nurse->fresh()->current_status);
        $this->assertTrue(
            NurseCpdRecord::query()
                ->where('nurse_id', $nurse->id)
                ->where('title', 'BLS 2026')
                ->whereNull('external_id')
                ->exists(),
        );

        config([
            'spmjm.mycpd.records' => [
                $this->demoRecord('Pengurusan Infeksi dikemas kini', 6, 8),
            ],
        ]);

        $this->artisan('cpd:sync-mycpd')->assertSuccessful();

        $record->refresh();

        $this->assertSame('Pengurusan Infeksi dikemas kini', $record->title);
        $this->assertSame('6.00', $record->hours);
        $this->assertSame(8, $record->points);
        $this->assertSame(1, NurseCpdRecord::query()->where('nurse_id', $nurse->id)->where('external_id', 'MYCPD-N001-001')->count());
        $this->assertSame($originalStatus, $nurse->fresh()->current_status);
    }

    public function test_second_sync_does_not_duplicate_external_id(): void
    {
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        config([
            'spmjm.mycpd.records' => [
                $this->demoRecord('Pengurusan Infeksi 2026', 4, 5),
            ],
        ]);

        $this->artisan('cpd:sync-mycpd')->assertSuccessful();
        $this->artisan('cpd:sync-mycpd')->assertSuccessful();

        $this->assertSame(1, NurseCpdRecord::query()->where('nurse_id', $nurse->id)->where('external_id', 'MYCPD-N001-001')->count());
        $this->assertSame(2, NurseCpdRecord::query()->where('nurse_id', $nurse->id)->count());
    }

    public function test_sync_deletes_mycpd_records_missing_from_the_payload(): void
    {
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        config([
            'spmjm.mycpd.records' => [
                $this->demoRecord('Pengurusan Infeksi 2026', 4, 5),
            ],
        ]);

        $this->artisan('cpd:sync-mycpd')->assertSuccessful();

        config([
            'spmjm.mycpd.records' => [],
        ]);

        $this->artisan('cpd:sync-mycpd')->assertSuccessful();

        $this->assertSame(0, NurseCpdRecord::query()->where('nurse_id', $nurse->id)->where('source', NurseCpdRecord::SOURCE_MYCPD)->count());
        $this->assertTrue(
            NurseCpdRecord::query()
                ->where('nurse_id', $nurse->id)
                ->where('title', 'BLS 2026')
                ->exists(),
        );
    }

    public function test_hr_can_sync_mycpd_from_the_profile_tab(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $other = Nurse::query()->where('staff_no', 'N002')->first();

        config([
            'spmjm.mycpd.records' => [
                $this->demoRecord('Pengurusan Infeksi 2026', 4, 5),
                [
                    'ic_no' => '880202105432',
                    'external_id' => 'MYCPD-N002-001',
                    'title' => 'Kursus N002',
                    'training_type' => 'Basic Life Support',
                    'hours' => 2,
                    'points' => 2,
                    'completed_at' => '2026-09-01',
                    'expires_at' => '2027-09-01',
                    'status' => 'sah',
                ],
            ],
        ]);

        Livewire::actingAs($hr)
            ->test(CpdRecordsRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => ViewNurse::class,
            ])
            ->callTableAction('semakMyCpd')
            ->assertHasNoErrors()
            ->assertSee('Pengurusan Infeksi 2026');

        $this->assertSame(1, NurseCpdRecord::query()->where('nurse_id', $nurse->id)->where('external_id', 'MYCPD-N001-001')->count());
        $this->assertSame(0, NurseCpdRecord::query()->where('nurse_id', $other->id)->where('external_id', 'MYCPD-N002-001')->count());
        $this->assertSame('aktif', $nurse->fresh()->current_status);
    }

    public function test_auditor_does_not_see_semak_mycpd_button(): void
    {
        $auditor = User::query()->where('email', 'auditor@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($auditor)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee('Continuing Professional Development (CPD)')
            ->assertSee('BLS 2026')
            ->assertDontSee('Semak myCPD');

        Livewire::actingAs($auditor)
            ->test(CpdRecordsRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => ViewNurse::class,
            ])
            ->assertTableActionHidden('semakMyCpd')
            ->assertSee('BLS 2026');
    }

    public function test_matron_can_view_cpd_tab_on_allowed_profile(): void
    {
        $matron = User::query()->where('email', 'matron@profiling.demo')->first();
        $icuNurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($matron)
            ->get('/admin/jururawat/'.$icuNurse->id)
            ->assertOk()
            ->assertSee('Continuing Professional Development (CPD)')
            ->assertSee('Rekod latihan dan mata CPD yang diambil daripada myCPD.')
            ->assertSee('BLS 2026')
            ->assertDontSee('Semak myCPD')
            ->assertDontSee('Cipta');

        Livewire::actingAs($matron)
            ->test(CpdRecordsRelationManager::class, [
                'ownerRecord' => $icuNurse,
                'pageClass' => ViewNurse::class,
            ])
            ->assertSee('BLS 2026')
            ->assertTableActionHidden('semakMyCpd');
    }

    public function test_nurse_can_view_cpd_tab_on_own_profile(): void
    {
        $nurseUser = User::query()->where('email', 'jururawat@profiling.demo')->first();
        $icuNurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($nurseUser)
            ->get('/admin/profil-saya')
            ->assertOk()
            ->assertSee('Continuing Professional Development (CPD)')
            ->assertSee('Rekod latihan dan mata CPD yang diambil daripada myCPD.')
            ->assertSee('BLS 2026')
            ->assertDontSee('Semak myCPD');

        Livewire::actingAs($nurseUser)
            ->test(CpdRecordsRelationManager::class, [
                'ownerRecord' => $icuNurse,
                'pageClass' => ViewNurse::class,
            ])
            ->assertSee('BLS 2026')
            ->assertTableActionHidden('semakMyCpd');
    }

    /**
     * @return array{ic_no: string, external_id: string, title: string, training_type: string, hours: int, points: int, completed_at: string, expires_at: string, status: string}
     */
    private function demoRecord(string $title, int $hours, int $points): array
    {
        return [
            'ic_no' => '900101145678',
            'external_id' => 'MYCPD-N001-001',
            'title' => $title,
            'training_type' => 'Basic Life Support',
            'hours' => $hours,
            'points' => $points,
            'completed_at' => '2026-10-01',
            'expires_at' => '2027-10-01',
            'status' => 'sah',
        ];
    }
}
