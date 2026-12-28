<?php

namespace Tests\Feature;

use App\Filament\Resources\TpcCertificateApplications\Pages\EditTpcCertificateApplication;
use App\Filament\Resources\TpcCertificateApplications\Pages\ListTpcCertificateApplications;
use App\Filament\Resources\TpcCertificateApplications\Pages\PayTpcCertificateApplication;
use App\Filament\Resources\TpcCertificateApplications\Pages\ViewTpcCertificateApplication;
use App\Models\Facility;
use App\Models\Payment;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Models\TpcQuota;
use App\Models\User;
use App\Support\Tpc\CertificateFormCatalog;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class TpcCertificateJourneyTest extends TestCase
{
    use RefreshDatabase;

    private User $applicant;

    private User $unitTpc;

    private User $registrar;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-01-04 09:00:00');
        // Livewire would take files uploaded "today" for leftovers, because the clock above is ahead of the disk's.
        config(['livewire.temporary_file_upload.cleanup' => false, 'spmjm.tpc.payment_simulation' => true]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $hospital = Facility::factory()->privateHospital()->create(['name' => 'Hospital Seri Damai']);
        TpcQuota::factory()->for($hospital)->create(['count' => 1]);
        $this->applicant = User::factory()->facilityUser($hospital)->create();
        $this->unitTpc = User::factory()->unitTpc()->create();
        $this->registrar = User::factory()->registrar()->create(['name' => 'Puan Pendaftar']);
    }

    public function test_new_certificate_and_its_renewal_from_application_to_card(): void
    {
        $first = $this->newCertificate();

        $this->assertSame('selesai', $first->status);
        $this->assertSame(
            // The failed attempt to pay is a step 02 of its own, and so is the corrected form of step 01.
            ['01', '02', '02', '03', '04', '01', '04', '05', '06', '07', '08'],
            $first->events()->orderBy('id')->pluck('step')->all(),
        );

        // Within the last two months of the certificate the same nurse is renewed.
        $this->travelTo('2027-11-15 09:00:00');
        $renewal = $this->renewal($first->nurse);

        $this->assertSame(['selesai', 'TPC-RT-2027-0001'], [$renewal->status, $renewal->reference_no]);

        [$earlier, $later] = TpcCertificate::query()->orderBy('starts_on')->get()->all();
        $this->assertSame(1, TpcNurse::query()->count());
        $this->assertSame($earlier->tpc_no, $later->tpc_no);
        $this->assertSame(
            [['2027-01-04', '2028-01-03'], ['2028-01-04', '2029-01-03']],
            array_map(fn (TpcCertificate $certificate): array => [$certificate->starts_on->toDateString(), $certificate->expires_on->toDateString()], [$earlier, $later]),
        );

        $payments = Payment::query()->orderBy('id')->get();
        $this->assertSame([5000, 7000, 5000, 7000], $payments->pluck('amount_sen')->all());
        $this->assertCount(4, $payments->pluck('receipt_no')->filter()->unique());
        $this->assertSame([1, 0, 0, 0], $payments->pluck('failed_attempts')->all());
    }

    private function newCertificate(): TpcCertificateApplication
    {
        // 01: the hospital fills in the form and submits it.
        $this->start('NT');
        $application = TpcCertificateApplication::query()->sole();
        $this->fillNurseForm($this->screen($this->applicant, EditTpcCertificateApplication::class, $application), $application)
            ->callAction('hantar')
            ->assertHasNoErrors()
            ->assertNotified('Permohonan dihantar');

        // 02–03: the first attempt to pay fails, the second goes through.
        $this->screen($this->applicant, PayTpcCertificateApplication::class, $application)
            ->callAction('gagal')
            ->callAction('berjaya')
            ->assertNotified('Bayaran RM50.00 diterima');

        // 04: incomplete once, corrected without another payment, then complete.
        $this->screen($this->unitTpc, ViewTpcCertificateApplication::class, $application)
            ->callAction('pulangkan', ['reason' => 'Lesen amalan tidak jelas.'])
            ->assertHasNoFormErrors();
        $this->screen($this->applicant, EditTpcCertificateApplication::class, $application)
            ->assertSee('Lesen amalan tidak jelas.')
            ->fillForm(['declaration_accepted' => true])
            ->callAction('hantar')
            ->assertHasNoErrors();
        $this->assertSame('menunggu_semakan', $application->fresh()->status);

        $this->screen($this->unitTpc, ViewTpcCertificateApplication::class, $application)
            ->callAction('rekodSemakan', [
                'review_data' => [
                    'vor_received_on' => '2026-12-01',
                    'vot_received_on' => '2026-12-02',
                    'good_standing_received_on' => '2026-12-03',
                    'exam_outcome' => 'dikecualikan',
                    'exam_exemption_reason' => 'Pengajar pasca asas.',
                ],
                'review_attachments' => array_map(
                    fn (string $label): array => [UploadedFile::fake()->create("{$label}.pdf", 20, 'application/pdf')],
                    CertificateFormCatalog::REVIEW_ATTACHMENTS,
                ),
            ])
            ->assertHasNoFormErrors();

        $this->issue($application);

        return $application->fresh();
    }

    private function renewal(TpcNurse $nurse): TpcCertificateApplication
    {
        $this->start('RT', ['nurse' => $nurse->id]);
        $application = TpcCertificateApplication::query()->where('type', 'RT')->sole();

        $this->fillNurseForm($this->screen($this->applicant, EditTpcCertificateApplication::class, $application), $application)
            ->callAction('hantar')
            ->assertHasNoErrors();
        $this->screen($this->applicant, PayTpcCertificateApplication::class, $application)->callAction('berjaya');

        $this->issue($application);

        return $application->fresh();
    }

    /**
     * From a complete application to the printed card, steps 04 to 08.
     */
    private function issue(TpcCertificateApplication $application): void
    {
        $this->screen($this->unitTpc, ViewTpcCertificateApplication::class, $application)
            ->callAction('lengkap')
            ->assertNotified('Permohonan lengkap. Fasiliti diminta membayar RM70.00');
        $this->screen($this->applicant, PayTpcCertificateApplication::class, $application)
            ->callAction('berjaya')
            ->assertNotified('Bayaran RM70.00 diterima');
        $this->screen($this->unitTpc, ViewTpcCertificateApplication::class, $application)
            ->callAction('janaSijil')
            ->assertNotified('Sijil dijana dan dihantar kepada Pendaftar');
        $this->screen($this->registrar, ViewTpcCertificateApplication::class, $application)
            ->callAction('sahkan')
            ->assertNotified('Sijil TPC disahkan');

        foreach (['letter', 'card'] as $document) {
            $this->actingAs($this->applicant)
                ->get(route("tpc.certificate.{$document}", $application))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        }

        $this->assertNotNull($application->fresh()->certificate->printed_at);
        $this->get($application->fresh()->certificate->verificationUrl())->assertOk()->assertSee($application->fresh()->certificate->tpc_no);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function start(string $type, array $data = []): void
    {
        Livewire::withQueryParams(['jenis' => $type])->actingAs($this->applicant)->test(ListTpcCertificateApplications::class)
            ->callAction('mohon', $data)
            ->assertHasNoActionErrors()
            ->assertRedirect();
    }

    private function fillNurseForm(Testable $page, TpcCertificateApplication $application): Testable
    {
        $answers = array_intersect_key([
            'nama' => 'Maria Santos',
            'pasport' => 'P1234567A',
            'warganegara' => 'Filipina',
            'jantina' => 'Perempuan',
            'tarikh_lahir' => '1992-03-10',
            'tempat_lahir' => 'Cebu',
            'taraf_perkahwinan' => 'Bujang',
            'alamat_tetap' => '12 Mabini Street, Cebu City',
            'alamat_surat' => 'Jalan Damai 1, 50450 Kuala Lumpur',
            'telefon' => '012-3000000',
            'emel' => 'maria.santos@contoh.test',
            'kelayakan' => 'am',
            'institusi_latihan' => 'Cebu College of Nursing',
            'alamat_institusi' => 'Osmena Boulevard, Cebu City',
            'latihan_mula' => '2010-06-01',
            'latihan_tamat' => '2014-04-30',
            'pos_basik' => 'Perawatan Rapi',
            'pengalaman_tahun' => 8,
            'lembaga_asal' => 'Professional Regulation Commission',
            'no_daftar_asal' => 'RN-0812345',
            'tarikh_daftar_asal' => '2014-09-15',
        ], array_flip(CertificateFormCatalog::fieldsFor($application->type)));

        if ($application->type === 'RT') {
            // Who the nurse is comes from the record and cannot be typed again.
            $answers = array_diff_key($answers, array_flip(['nama', 'warganegara', 'jantina', 'tarikh_lahir']));
        }

        $page->fillForm([
            ...collect($answers)->mapWithKeys(fn (mixed $answer, string $field): array => ["form_data.{$field}" => $answer])->all(),
            'declaration_name' => 'Aminah binti Yusof',
            'declaration_position' => 'Ketua Sumber Manusia',
            'declaration_accepted' => true,
        ]);

        foreach (CertificateFormCatalog::requiredAttachments($application) as $kind) {
            $page->fillForm(["attachments.{$kind}" => $kind === 'gambar'
                ? UploadedFile::fake()->image('wajah.png', 413, 531)
                : [UploadedFile::fake()->create("{$kind}.pdf", 50, 'application/pdf')]]);
        }

        return $page;
    }

    /**
     * @param  class-string  $page
     */
    private function screen(User $user, string $page, TpcCertificateApplication $application): Testable
    {
        return Livewire::actingAs($user)->test($page, ['record' => $application->id]);
    }
}
