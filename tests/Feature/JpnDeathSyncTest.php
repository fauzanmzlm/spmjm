<?php

namespace Tests\Feature;

use App\Filament\Imports\DeathCandidateImporter;
use App\Filament\Pages\MeninggalDunia;
use App\Models\DeathCandidate;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\User;
use App\Support\CancelNurseDeath;
use App\Support\RecordNurseDeath;
use App\Support\ReviewDeathCandidate;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class JpnDeathSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->travelTo('2026-12-20 12:00:00');
    }

    public function test_jpn_sync_creates_pending_candidate_without_changing_nurse_status(): void
    {
        $nurse = Nurse::query()->where('staff_no', 'N004')->first();
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();

        $this->artisan('deaths:sync-jpn')->assertSuccessful();

        $candidate = DeathCandidate::query()->where('nurse_id', $nurse->id)->first();

        $this->assertNotNull($candidate);
        $this->assertSame(DeathCandidate::STATUS_PENDING, $candidate->status);
        $this->assertSame(DeathCandidate::SOURCE_JPN, $candidate->source);
        $this->assertSame('2026-11-02', $candidate->died_on?->toDateString());
        $this->assertSame('aktif', $nurse->fresh()->current_status);
        $this->assertNull($nurse->fresh()->died_on);
        $this->assertTrue($hr->notifications()->exists());

        $this->artisan('deaths:sync-jpn')->assertSuccessful();

        $this->assertSame(1, DeathCandidate::query()->where('nurse_id', $nurse->id)->count());
    }

    public function test_hr_can_confirm_pending_jpn_candidate(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N004')->first();
        $license = NurseLicense::query()->where('nurse_id', $nurse->id)->where('status', 'aktif')->first();

        $this->artisan('deaths:sync-jpn')->assertSuccessful();

        $candidate = DeathCandidate::query()->where('nurse_id', $nurse->id)->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->assertSee('Farah Idris')
            ->assertSee('JPN')
            ->callTableAction('sahkan', $candidate)
            ->assertHasNoErrors();

        $nurse->refresh();
        $candidate->refresh();
        $license?->refresh();

        $this->assertSame(DeathCandidate::STATUS_CONFIRMED, $candidate->status);
        $this->assertSame('meninggal', $nurse->current_status);
        $this->assertSame('2026-11-02', $nurse->died_on?->toDateString());
        $this->assertSame('Rekod kematian JPN', $nurse->death_notes);

        if ($license) {
            $this->assertSame('luput', $license->status);
        }
    }

    public function test_hr_can_confirm_pending_candidates_in_bulk(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $first = Nurse::query()->where('staff_no', 'N004')->first();
        $second = Nurse::query()->where('staff_no', 'N005')->first();

        config([
            'spmjm.jpn.matches' => [
                [
                    'ic_no' => '920303086543',
                    'name' => 'Farah Idris',
                    'died_on' => '2026-11-02',
                    'notes' => 'Rekod kematian JPN',
                ],
                [
                    'ic_no' => '850404145555',
                    'name' => 'Kumar A/L Devi',
                    'died_on' => '2026-11-03',
                    'notes' => 'Rekod kedua',
                ],
            ],
        ]);

        $this->artisan('deaths:sync-jpn')->assertSuccessful();

        $candidates = DeathCandidate::query()->pending()->orderBy('id')->get();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->callTableBulkAction('sahkanPukal', $candidates)
            ->assertHasNoErrors();

        $this->assertSame('meninggal', $first->fresh()->current_status);
        $this->assertSame('meninggal', $second->fresh()->current_status);
        $this->assertSame(0, DeathCandidate::query()->pending()->count());
    }

    public function test_hr_rejecting_candidate_keeps_nurse_active(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N004')->first();

        $this->artisan('deaths:sync-jpn')->assertSuccessful();

        $candidate = DeathCandidate::query()->where('nurse_id', $nurse->id)->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->callTableAction('tolak', $candidate, [
                'reject_reason' => 'Identiti tidak sepadan',
            ])
            ->assertHasNoErrors();

        $candidate->refresh();
        $nurse->refresh();

        $this->assertSame(DeathCandidate::STATUS_REJECTED, $candidate->status);
        $this->assertSame('Identiti tidak sepadan', $candidate->reject_reason);
        $this->assertSame('aktif', $nurse->current_status);
        $this->assertNull($nurse->died_on);
    }

    public function test_import_creates_pending_candidate_and_rejects_unknown_identity_number(): void
    {
        $nurse = Nurse::query()->where('staff_no', 'N002')->first();

        DeathCandidateImporter::test()
            ->import([
                'ic_no' => '880202-10-5432',
                'source_name' => 'Siti Aminah',
                'died_on' => '2026-12-10',
                'notes' => 'Import hospital',
            ])
            ->assertImported();

        $candidate = DeathCandidate::query()->where('nurse_id', $nurse->id)->first();

        $this->assertNotNull($candidate);
        $this->assertSame(DeathCandidate::SOURCE_IMPORT, $candidate->source);
        $this->assertSame(DeathCandidate::STATUS_PENDING, $candidate->status);
        $this->assertSame('aktif', $nurse->fresh()->current_status);

        DeathCandidateImporter::test()
            ->import([
                'ic_no' => '000000000000',
                'source_name' => 'Tiada Rekod',
                'died_on' => '2026-12-10',
                'notes' => 'Tidak wujud',
            ])
            ->assertHasRowFailure('Jururawat dengan No. KP ini tidak dijumpai.');

        DeathCandidateImporter::test()
            ->import([
                'ic_no' => '900101145678',
                'source_name' => 'Aina Rahman',
                'died_on' => 'bukan-tarikh',
                'notes' => 'Tarikh rosak',
            ])
            ->assertHasRowFailure('Tarikh Meninggal tidak sah.');
    }

    public function test_import_accepts_passport_identity_number(): void
    {
        $nurse = Nurse::query()->where('staff_no', 'N003')->first();

        DeathCandidateImporter::test()
            ->import([
                'ic_no' => 'P9988776',
                'source_name' => 'Mei Ling Tan',
                'died_on' => '2026-12-11',
                'notes' => 'Import pasport',
            ])
            ->assertImported();

        $this->assertSame(DeathCandidate::STATUS_PENDING, DeathCandidate::query()->where('nurse_id', $nurse->id)->value('status'));
        $this->assertSame('aktif', $nurse->fresh()->current_status);
    }

    public function test_jpn_sync_skips_deceased_nurses_and_passport_identity_numbers(): void
    {
        $deceased = Nurse::query()->where('staff_no', 'N004')->first();
        $passport = Nurse::query()->where('staff_no', 'N003')->first();

        RecordNurseDeath::handle($deceased, '2026-11-02', 'Sudah direkodkan');

        config([
            'spmjm.jpn.matches' => [
                [
                    'ic_no' => '920303086543',
                    'name' => 'Farah Idris',
                    'died_on' => '2026-11-02',
                    'notes' => 'Rekod kematian JPN',
                ],
                [
                    'ic_no' => 'P9988776',
                    'name' => 'Mei Ling Tan',
                    'died_on' => '2026-11-04',
                    'notes' => 'Pasport',
                ],
            ],
        ]);

        $this->artisan('deaths:sync-jpn')->assertSuccessful();

        $this->assertSame(0, DeathCandidate::query()->pending()->count());
        $this->assertSame('meninggal', $deceased->fresh()->current_status);
        $this->assertSame('aktif', $passport->fresh()->current_status);
    }

    public function test_jpn_sync_flags_mismatched_source_name(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();

        config([
            'spmjm.jpn.matches' => [
                [
                    'ic_no' => '920303086543',
                    'name' => 'Nama Berbeza',
                    'died_on' => '2026-11-02',
                    'notes' => 'Rekod kematian JPN',
                ],
            ],
        ]);

        $this->artisan('deaths:sync-jpn')->assertSuccessful();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->assertSee('Farah Idris')
            ->assertSee('Nama tidak sepadan');
    }

    public function test_pending_table_filters_by_source(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $jpnNurse = Nurse::query()->where('staff_no', 'N004')->first();
        $importNurse = Nurse::query()->where('staff_no', 'N002')->first();

        $this->artisan('deaths:sync-jpn')->assertSuccessful();

        DeathCandidateImporter::test()
            ->import([
                'ic_no' => '880202105432',
                'source_name' => 'Siti Aminah',
                'died_on' => '2026-12-10',
                'notes' => 'Import hospital',
            ])
            ->assertImported();

        $jpnCandidate = DeathCandidate::query()->where('nurse_id', $jpnNurse->id)->first();
        $importCandidate = DeathCandidate::query()->where('nurse_id', $importNurse->id)->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->assertCanSeeTableRecords([$jpnCandidate, $importCandidate])
            ->filterTable('source', DeathCandidate::SOURCE_JPN)
            ->assertCanSeeTableRecords([$jpnCandidate])
            ->assertCanNotSeeTableRecords([$importCandidate]);
    }

    public function test_pending_table_filters_by_name_warning(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $matched = Nurse::query()->where('staff_no', 'N002')->first();
        $mismatched = Nurse::query()->where('staff_no', 'N004')->first();

        config([
            'spmjm.jpn.matches' => [
                [
                    'ic_no' => '920303086543',
                    'name' => 'Nama Berbeza',
                    'died_on' => '2026-11-02',
                    'notes' => 'Rekod kematian JPN',
                ],
            ],
        ]);

        $this->artisan('deaths:sync-jpn')->assertSuccessful();

        DeathCandidateImporter::test()
            ->import([
                'ic_no' => '880202105432',
                'source_name' => 'Siti Aminah',
                'died_on' => '2026-12-10',
                'notes' => 'Import hospital',
            ])
            ->assertImported();

        $matchedCandidate = DeathCandidate::query()->where('nurse_id', $matched->id)->first();
        $mismatchedCandidate = DeathCandidate::query()->where('nurse_id', $mismatched->id)->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->assertCanSeeTableRecords([$matchedCandidate, $mismatchedCandidate])
            ->filterTable('name_warning', true)
            ->assertCanSeeTableRecords([$mismatchedCandidate])
            ->assertCanNotSeeTableRecords([$matchedCandidate]);
    }

    public function test_auditor_can_view_pending_candidates_with_masked_identity_number(): void
    {
        $auditor = User::query()->where('email', 'auditor@profiling.demo')->first();

        $this->artisan('deaths:sync-jpn')->assertSuccessful();

        $candidate = DeathCandidate::query()->pending()->first();

        $this->actingAs($auditor)
            ->get('/admin/meninggal-dunia')
            ->assertOk()
            ->assertSee('Farah Idris')
            ->assertSee('********6543')
            ->assertDontSee('920303086543')
            ->assertDontSee('Sahkan')
            ->assertSee('Set Semula')
            ->assertDontSee('Semak JPN Sekarang');

        Livewire::actingAs($auditor)
            ->test(MeninggalDunia::class)
            ->assertActionHidden('semakJpn')
            ->assertActionHidden('import')
            ->assertTableActionHidden('sahkan', $candidate)
            ->assertTableActionHidden('tolak', $candidate);

        try {
            ReviewDeathCandidate::confirm($candidate, $auditor);
            $this->fail('Juruaudit tidak sepatutnya boleh mengesahkan calon kematian.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertSame('aktif', $candidate->nurse->fresh()->current_status);
        $this->assertSame(DeathCandidate::STATUS_PENDING, $candidate->fresh()->status);
    }

    public function test_hr_can_download_death_import_template(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = User::query()->where('email', 'jururawat@profiling.demo')->first();

        $this->actingAs($hr)
            ->get('/meninggal-dunia/templat')
            ->assertOk()
            ->assertHeader('content-disposition');

        $this->actingAs($nurse)
            ->get('/meninggal-dunia/templat')
            ->assertForbidden();
    }

    public function test_hr_can_run_jpn_sync_from_the_death_page(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N004')->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->callAction('semakJpn')
            ->assertHasNoErrors()
            ->assertSee('Farah Idris');

        $this->assertSame('aktif', $nurse->fresh()->current_status);
        $this->assertSame(1, DeathCandidate::query()->pending()->count());
    }

    public function test_jpn_sync_creates_pending_candidate_after_death_is_cancelled(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N004')->first();

        $this->artisan('deaths:sync-jpn')->assertSuccessful();

        $candidate = DeathCandidate::query()->where('nurse_id', $nurse->id)->first();

        Livewire::actingAs($hr)
            ->test(MeninggalDunia::class)
            ->callTableAction('sahkan', $candidate)
            ->assertHasNoErrors();

        CancelNurseDeath::handle($nurse->fresh(), $hr, 'Pengesahan tersilap');

        $this->artisan('deaths:sync-jpn')->assertSuccessful();

        $this->assertSame('aktif', $nurse->fresh()->current_status);
        $this->assertSame(DeathCandidate::STATUS_CONFIRMED, $candidate->fresh()->status);
        $this->assertSame(1, DeathCandidate::query()->where('nurse_id', $nurse->id)->pending()->count());
        $this->assertSame(2, DeathCandidate::query()->where('nurse_id', $nurse->id)->count());
    }
}
