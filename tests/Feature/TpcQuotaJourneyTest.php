<?php

namespace Tests\Feature;

use App\Filament\Resources\TpcQuotaApplications\Pages\EditTpcQuotaApplication;
use App\Filament\Resources\TpcQuotaApplications\Pages\ListTpcQuotaApplications;
use App\Filament\Resources\TpcQuotaApplications\Pages\ViewTpcQuotaApplication;
use App\Models\AuditLog;
use App\Models\Facility;
use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Models\User;
use App\Support\Tpc\QuotaFormCatalog;
use Closure;
use Database\Seeders\TpcQuotaSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TpcQuotaJourneyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-01-04 09:00:00');
        // Livewire would take files uploaded "today" for leftovers, because the clock above is ahead of the disk's.
        config(['livewire.temporary_file_upload.cleanup' => false]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_demo_accounts_exist(): void
    {
        $this->seed();

        $accounts = User::query()->with('facility')->whereIn('role', ['fasiliti', 'unit_tpc', 'pendaftar'])->get();

        $this->assertEqualsCanonicalizing([
            ['fasiliti@profiling.demo', 'fasiliti', 'Hospital Seri Damai'],
            ['kolej@profiling.demo', 'fasiliti', 'Kolej Damai'],
            ['unit.tpc@profiling.demo', 'unit_tpc', null],
            ['pendaftar@profiling.demo', 'pendaftar', null],
        ], $accounts->map(fn (User $user): array => [$user->email, $user->role, $user->facility?->name])->all());
        $this->assertTrue($accounts->every(fn (User $user): bool => $user->hasRole($user->role)));
        $this->assertSame(0, TpcQuotaApplication::query()->count(), 'Permohonan contoh hanya untuk persekitaran tempatan.');
    }

    public function test_demo_applications_cover_the_main_states_and_are_seeded_once(): void
    {
        $this->seed();
        $this->seed(TpcQuotaSeeder::class);
        $this->seed(TpcQuotaSeeder::class);

        $applications = TpcQuotaApplication::query()->with('facility')->orderBy('id')->get();

        $this->assertSame([
            ['Hospital Seri Damai', 'NK', 'selesai', 10],
            ['Hospital Seri Damai', 'AK', 'tidak_lengkap', null],
            ['Kolej Damai', 'NK', 'menunggu_semakan', null],
        ], $applications->map(fn (TpcQuotaApplication $application): array => [
            $application->facility->name, $application->type, $application->status, $application->approved_count,
        ])->all());
        $this->assertSame(10, TpcQuota::query()->sole()->count);
        $this->assertSame(4, User::query()->whereIn('role', ['fasiliti', 'unit_tpc', 'pendaftar'])->count());

        foreach ($applications as $application) {
            foreach ($application->attachments as $paths) {
                Storage::disk('local')->assertExists($paths);
            }
        }
    }

    /**
     * @return array<string, array{0: string, 1: Closure(Facility): mixed, 2: array{0: int, 1: string, 2: string}}>
     */
    public static function journeys(): array
    {
        return [
            'kuota baharu' => ['NK', fn (): null => null, [8, '2027-01-04', '2030-01-03']],
            'pembaharuan kuota dalam sistem' => [
                'RK',
                fn (Facility $facility): TpcQuota => TpcQuota::factory()->for($facility)->expiringOn('2027-03-01')->create(['count' => 20]),
                [8, '2027-03-02', '2030-03-01'],
            ],
            'penambahan pada kuota sebelum sistem' => ['AK', fn (): null => null, [28, null, '2028-06-30']],
        ];
    }

    /**
     * @param  Closure(Facility): mixed  $arrange
     * @param  array{0: int, 1: string|null, 2: string}  $expectedQuota
     */
    #[DataProvider('journeys')]
    public function test_whole_journey(string $type, Closure $arrange, array $expectedQuota): void
    {
        $hospital = Facility::factory()->privateHospital()->create(['name' => 'Hospital Seri Damai']);
        $applicant = User::factory()->facilityUser($hospital)->create();
        $unitTpc = User::factory()->unitTpc()->create();
        $registrar = User::factory()->registrar()->create();
        $arrange($hospital);

        // 01: the facility fills in the form and submits it.
        Livewire::withQueryParams(['jenis' => $type])->actingAs($applicant)->test(ListTpcQuotaApplications::class)
            ->callAction('mohon')
            ->assertRedirect();
        $application = TpcQuotaApplication::query()->sole();

        $this->fillEmployerForm($this->screen($applicant, EditTpcQuotaApplication::class, $application), $type)
            ->callAction('hantar')
            ->assertHasNoErrors()
            ->assertNotified('Permohonan dihantar');

        // 02–04: the TPC unit finds it incomplete and the facility sends it again.
        $this->screen($unitTpc, ViewTpcQuotaApplication::class, $application)
            ->callAction('pulangkan', ['reason' => 'Salinan APC tidak jelas.'])
            ->assertHasNoFormErrors();
        $this->screen($applicant, EditTpcQuotaApplication::class, $application)
            ->assertSee('Salinan APC tidak jelas.')
            ->fillForm(['declaration_accepted' => true])
            ->callAction('hantar')
            ->assertHasNoErrors()
            // An upload field that still holds files asks for them again, which the closed form refuses with an error.
            ->assertSet('data.attachments', null);
        $this->assertNotEmpty($application->fresh()->attachments);

        // 05–07: letter, decision and sending.
        $this->screen($unitTpc, ViewTpcQuotaApplication::class, $application)->callAction('janaSurat', ['approved_count' => 8])->assertHasNoFormErrors();
        $this->screen($registrar, ViewTpcQuotaApplication::class, $application)->callAction('lulus');
        $this->screen($unitTpc, ViewTpcQuotaApplication::class, $application)->callAction('hantarSurat');

        // 08: the facility opens its letter.
        $this->actingAs($applicant)
            ->get(route('tpc.quota.letter', $application))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $application->refresh();
        $quota = TpcQuota::latestFor($hospital->id);
        $this->assertSame(['selesai', "TPC-{$type}-2027-0001"], [$application->status, $application->reference_no]);
        $this->assertNotNull($application->received_at);
        $this->assertSame($expectedQuota, [$quota->count, $quota->starts_on?->toDateString(), $quota->expires_on->toDateString()]);
        $this->assertSame(['01', '03', '04', '05', '06', '07', '08'], $application->events()->orderBy('id')->pluck('step')->all());
        $this->assertSame(
            [$applicant->id, $unitTpc->id, $applicant->id, $unitTpc->id, $registrar->id, $unitTpc->id, $applicant->id],
            AuditLog::query()
                ->where('target_type', TpcQuotaApplication::class)
                ->whereNotNull('meta->langkah')
                ->orderBy('id')
                ->pluck('actor_id')
                ->all(),
        );
    }

    private function fillEmployerForm(Testable $page, string $type): Testable
    {
        $page->fillForm([
            'form_data.alamat' => 'Jalan Damai 1, 50450 Kuala Lumpur',
            'form_data.telefon' => '03-20000000',
            'form_data.lesen_no' => 'LSN-001',
            'form_data.lesen_tarikh' => '2026-01-15',
            'form_data.katil_diluluskan' => 100,
            'form_data.katil_beroperasi' => 90,
            'form_data.bor' => 75,
            'form_data.asing_sedia_ada' => 1,
            'requested_count' => 10,
            'declaration_name' => 'Aminah binti Yusof',
            'declaration_position' => 'Ketua Sumber Manusia',
            'declaration_accepted' => true,
            ...($type === 'AK' ? ['legacy_letter_no' => 'KKM/LAMA/12', 'legacy_count' => 20, 'legacy_expires_on' => '2028-06-30'] : []),
        ]);

        foreach (array_keys($page->get('data.form_data.disiplin')) as $row) {
            foreach (array_keys(QuotaFormCatalog::DISCIPLINE_COLUMNS) as $column) {
                $page->set("data.form_data.disiplin.{$row}.{$column}", 5);
            }
        }

        $page->set('data.form_data.senarai_asing', ['baris' => [
            'nama' => 'Maria Santos', 'pasport' => 'P1234567', 'warganegara' => 'Filipina', 'tpc_no' => null,
        ]]);

        foreach (QuotaFormCatalog::requiredAttachments('GLO-1', $type, usesLegacyQuota: $type === 'AK') as $kind) {
            $page->fillForm(["attachments.{$kind}" => [UploadedFile::fake()->create("{$kind}.pdf", 50, 'application/pdf')]]);
        }

        return $page;
    }

    /**
     * @param  class-string  $page
     */
    private function screen(User $user, string $page, TpcQuotaApplication $application): Testable
    {
        return Livewire::actingAs($user)->test($page, ['record' => $application->id]);
    }
}
