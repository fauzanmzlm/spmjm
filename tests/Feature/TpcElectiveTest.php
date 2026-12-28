<?php

namespace Tests\Feature;

use App\Filament\Resources\TpcCertificateApplications\Pages\EditTpcCertificateApplication;
use App\Filament\Resources\TpcCertificateApplications\Pages\ListTpcCertificateApplications;
use App\Filament\Resources\TpcCertificateApplications\Pages\ViewTpcCertificateApplication;
use App\Filament\Resources\TpcCertificates\Pages\ListTpcCertificates;
use App\Models\Facility;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Models\TpcQuota;
use App\Models\User;
use App\Support\Tpc\CertificateCard;
use App\Support\Tpc\CertificateCriteria;
use App\Support\Tpc\CertificateEligibility;
use App\Support\Tpc\CertificateLetter;
use App\Support\Tpc\CertificatePeriod;
use App\Support\Tpc\CertificateSlots;
use App\Support\Tpc\CertificateSubmission;
use App\Support\Tpc\CertificateWorkflow;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TpcElectiveTest extends TestCase
{
    use RefreshDatabase;

    private Facility $college;

    private User $applicant;

    private User $unitTpc;

    private User $registrar;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-01-04 09:00:00');
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->college = Facility::factory()->college()->create(['name' => 'Kolej Damai']);
        $this->applicant = User::factory()->facilityUser($this->college)->create();
        $this->unitTpc = User::factory()->unitTpc()->create();
        $this->registrar = User::factory()->registrar()->create();
    }

    /**
     * The college has no quota at all, and the examination and Good Standing are never asked for.
     */
    public function test_elective_goes_from_application_to_certificate_without_a_quota(): void
    {
        $application = $this->elective()->create();

        CertificateWorkflow::submit($this->applicant, $application);
        $this->assertSame(['menunggu_bayaran_proses', 'TPC-ET-2027-0001'], [$application->status, $application->reference_no]);
        $this->assertSame(5000, CertificateWorkflow::duePayment($application)->amount_sen);
        CertificateWorkflow::confirmPayment($this->applicant, $application, 'TPC-PROSES', 'simulasi');

        $this->assertSame(
            ['Tarikh VOR diterima', 'Tarikh VOT diterima', 'Salinan Verification of Registration (VOR)', 'Salinan Verification of Training (VOT)'],
            CertificateSubmission::reviewGaps($application),
        );
        $this->recordReview($application);
        CertificateWorkflow::complete($this->unitTpc, $application);
        $this->assertSame(7000, CertificateWorkflow::duePayment($application)->amount_sen);
        CertificateWorkflow::confirmPayment($this->applicant, $application, 'TPC-SIJIL', 'simulasi');
        CertificateWorkflow::generate($this->unitTpc, $application);
        CertificateWorkflow::approve($this->registrar, $application);

        $certificate = $application->certificate()->sole();
        $this->assertTrue($certificate->is_elective);
        $this->assertSame(
            ['T0001', '2027-02-01', '2027-04-30', 'Hospital Penempatan'],
            [$certificate->tpc_no, $certificate->starts_on->toDateString(), $certificate->expires_on->toDateString(), $certificate->workplace],
        );
        $this->assertNull($certificate->nurse->first_certified_on, 'tempoh elektif bukan tempoh berkhidmat');
        Storage::disk('local')->assertExists([$certificate->card_path, $certificate->letter_path]);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: list<string>}>
     */
    public static function placements(): array
    {
        return [
            'tepat setahun' => ['2027-02-01', '2028-01-31', []],
            'lebih setahun' => ['2027-02-01', '2028-02-01', ['form_data.penempatan_tamat']],
            'tamat sebelum mula' => ['2027-02-01', '2027-01-31', ['form_data.penempatan_tamat']],
            'sudah tamat' => ['2026-11-01', '2027-01-03', ['form_data.penempatan_tamat']],
            'sedang berjalan' => ['2026-12-01', '2027-02-28', []],
            'bukan tarikh' => ['esok lusa', '2027-02-28', ['form_data.penempatan_mula']],
            'kosong' => ['', '', ['form_data.penempatan_mula', 'form_data.penempatan_tamat']],
        ];
    }

    /**
     * @param  list<string>  $errors
     */
    #[DataProvider('placements')]
    public function test_placement_lasts_a_year_at_most(string $from, string $to, array $errors): void
    {
        $application = $this->elective(['penempatan_mula' => $from, 'penempatan_tamat' => $to])->create();

        $this->assertSame($errors, $this->submissionErrors($application));
    }

    public function test_offer_letter_and_place_are_required(): void
    {
        $application = $this->elective(['tempat_penempatan' => ''])->create();
        $application->update(['attachments' => array_diff_key($application->attachments, ['surat_tawaran_elektif' => 1])]);

        $this->assertSame(['form_data.tempat_penempatan', 'attachments.surat_tawaran_elektif'], $this->submissionErrors($application));
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function approvals(): array
    {
        return [
            'sebelum penempatan' => ['2027-01-20', '2027-02-01', '2027-04-30'],
            'lewat' => ['2027-02-15', '2027-02-15', '2027-04-30'],
            'hari terakhir' => ['2027-04-30', '2027-04-30', '2027-04-30'],
        ];
    }

    #[DataProvider('approvals')]
    public function test_certificate_covers_the_placement_from_the_approval_on(string $approvedOn, string $startsOn, string $expiresOn): void
    {
        [$from, $to] = CertificatePeriod::for($this->elective()->create(), now()->parse($approvedOn));

        $this->assertSame([$startsOn, $expiresOn], [$from->toDateString(), $to->toDateString()]);
    }

    public function test_placement_that_ended_while_waiting_cannot_be_approved(): void
    {
        $application = $this->elective()->withStatus('menunggu_pengesahan')->create();
        $this->travelTo('2027-05-01 09:00:00');

        $this->assertSame('Tempoh penempatan elektif sudah tamat. Pulangkan permohonan untuk dikemas kini atau tutup.', $this->approvalError($application));
        $this->assertSame(0, TpcCertificate::query()->count());
    }

    public function test_elective_nurses_take_no_place_in_the_quota(): void
    {
        TpcQuota::factory()->for($this->college)->create(['count' => 1]);
        $this->elective()->withStatus('menunggu_semakan')->create();
        TpcCertificate::factory()->for($this->college)->elective()->create();

        $this->assertSame(0, CertificateSlots::for($this->college)->used);

        TpcCertificate::factory()->for($this->college)->create();
        $this->assertNotNull(CertificateEligibility::facilityBlock($this->college, 'NT'));
        $this->assertNull(CertificateEligibility::facilityBlock($this->college, 'ET'));
    }

    public function test_government_facility_cannot_apply(): void
    {
        $this->assertSame('Fasiliti ini tidak layak memohon TPC.', CertificateEligibility::facilityBlock(Facility::factory()->create(), 'ET'));
    }

    public function test_nurse_holds_one_certificate_at_a_time(): void
    {
        TpcQuota::factory()->for($this->college)->create();
        $nurse = TpcNurse::factory()->create();
        $person = ['nurse_name' => $nurse->name, 'passport_no' => $nurse->passport_no, 'nationality' => $nurse->nationality];
        $elective = TpcCertificate::factory()->for($this->college)->for($nurse, 'nurse')->elective()->create(['expires_on' => '2027-04-30']);

        $new = TpcCertificateApplication::factory()->for($this->college)->create($person);
        $another = $this->elective()->create();
        $another->update($person);
        $message = 'Jururawat ini masih ada sijil elektif hingga 30/04/2027. Mohon selepas sijil itu tamat atau dibatalkan.';
        $this->assertSame([$message, $message], [CertificateEligibility::nurseBlock($new), CertificateEligibility::nurseBlock($another)]);

        $elective->update(['cancelled_on' => '2027-01-04']);
        $this->assertNull(CertificateEligibility::nurseBlock($new));

        TpcCertificate::factory()->for($this->college)->for($nurse, 'nurse')->create();
        $this->assertSame('Jururawat ini sudah ada sijil di fasiliti ini.', CertificateEligibility::nurseBlock($another));
    }

    public function test_elective_certificate_is_neither_renewed_nor_reminded_about(): void
    {
        TpcQuota::factory()->for($this->college)->create();
        $certificate = TpcCertificate::factory()->for($this->college)->elective()->create(['expires_on' => '2027-01-20']);

        $this->assertFalse(CertificateEligibility::canRenew($this->applicant, $certificate));
        $this->assertCount(0, CertificateEligibility::renewableNurses($this->college));

        $this->artisan('tpc:notify-certificate-expiry')->assertSuccessful();
        $this->assertSame(0, $this->applicant->notifications()->count());

        $this->travelTo('2027-01-21 09:00:00');
        $this->assertSame('Jururawat ini tiada sijil di fasiliti ini. Gunakan Pendaftaran Baharu TPC.', CertificateEligibility::renewalBlock($this->college, $certificate->nurse));
        $this->assertFalse(CertificateEligibility::canRenew($this->applicant, $certificate));
    }

    /**
     * A regular certificate that has ended is still renewable, but not on top of an elective one.
     */
    public function test_renewal_waits_for_the_elective_certificate_to_end(): void
    {
        $nurse = TpcNurse::factory()->create();
        TpcCertificate::factory()->for($this->college)->for($nurse, 'nurse')->startingOn('2025-12-01')->create();
        $this->assertNull(CertificateEligibility::renewalBlock($this->college, $nurse));

        TpcCertificate::factory()->for($this->college)->for($nurse, 'nurse')->elective()->create(['expires_on' => '2027-04-30']);
        $this->assertStringContainsString('sijil elektif hingga 30/04/2027', CertificateEligibility::renewalBlock($this->college, $nurse));
    }

    public function test_employment_criteria_do_not_apply(): void
    {
        $application = $this->elective(['tarikh_lahir' => '2004-01-01', 'pengalaman_tahun' => 0, 'pos_basik' => ''])->create();

        $this->assertSame([], CertificateCriteria::warnings($application));
    }

    public function test_card_letter_and_public_page_name_the_placement(): void
    {
        $application = $this->elective()->withStatus('menunggu_pengesahan')->create();
        CertificateWorkflow::approve($this->registrar, $application);
        $certificate = $application->certificate()->sole();

        $card = CertificateCard::data($application, $certificate);
        $this->assertSame([true, 'HOSPITAL PENEMPATAN'], [$card['isElective'], $card['facility']]);
        $this->assertStringContainsString('ELECTIVE', view('reports.tpc-card', $card)->render());

        $rows = CertificateLetter::data($application, $certificate)['rows'];
        $this->assertSame(['Penempatan elektif', 'Hospital Penempatan', 'Kolej Damai'], [$rows['Jenis'], $rows['Tempat amalan'], $rows['Institusi pemohon']]);

        $this->get(route('tpc.verify', $certificate->verification_token))->assertOk()
            ->assertSee('Hospital Penempatan')->assertDontSee('Kolej Damai')->assertSee('Penempatan elektif / Elective placement');
    }

    public function test_screens_ask_only_for_what_an_elective_needs(): void
    {
        $this->actingAs($this->applicant)->get('/admin')->assertOk()->assertSee('Pendaftaran Elektif TPC');

        Livewire::actingAs($this->applicant)->withQueryParams(['jenis' => 'ET'])->test(ListTpcCertificateApplications::class)
            ->assertSee('Jururawat elektif tidak dikira dalam kuota JTWA.')
            ->assertActionHidden('mohonKuota')
            ->callAction('mohon');
        $draft = TpcCertificateApplication::query()->sole();
        $this->assertSame('ET', $draft->type);

        Livewire::actingAs($this->applicant)->test(EditTpcCertificateApplication::class, ['record' => $draft->getRouteKey()])
            ->assertFormFieldExists('form_data.tempat_penempatan')
            ->assertFormFieldExists('form_data.penempatan_mula')
            ->assertFormFieldExists('attachments.surat_tawaran_elektif')
            ->assertFormFieldDoesNotExist('xpats_ref')
            ->assertFormFieldDoesNotExist('attachments.sijil_mengajar');

        $application = $this->elective()->withStatus('menunggu_semakan')->create();
        Livewire::actingAs($this->unitTpc)->test(ViewTpcCertificateApplication::class, ['record' => $application->getRouteKey()])
            ->assertSee('Hospital Penempatan')
            ->assertDontSee('Good Standing')
            ->assertDontSee('Peperiksaan')
            ->mountAction('rekodSemakan')
            ->assertFormFieldExists('review_data.vor_received_on')
            ->assertFormFieldDoesNotExist('review_data.good_standing_received_on')
            ->assertFormFieldDoesNotExist('review_data.exam_outcome');
    }

    public function test_register_marks_elective_certificates(): void
    {
        TpcCertificate::factory()->for($this->college)->elective()->create();

        Livewire::actingAs($this->unitTpc)->test(ListTpcCertificates::class)->assertSee('Elektif');
    }

    /**
     * @param  array<string, mixed>  $formData
     */
    private function elective(array $formData = [])
    {
        return TpcCertificateApplication::factory()->college($this->college)->elective()->ready($formData);
    }

    private function recordReview(TpcCertificateApplication $application): void
    {
        CertificateWorkflow::saveReview($this->unitTpc, $application, [
            'review_data' => ['vor_received_on' => '2026-12-01', 'vot_received_on' => '2026-12-02'],
            'review_attachments' => ['vor' => ["{$application->reviewDirectory()}/vor.pdf"], 'vot' => ["{$application->reviewDirectory()}/vot.pdf"]],
        ]);
    }

    /**
     * @return list<string>
     */
    private function submissionErrors(TpcCertificateApplication $application): array
    {
        try {
            CertificateWorkflow::submit($this->applicant, $application);
        } catch (ValidationException $exception) {
            return array_keys($exception->errors());
        }

        return [];
    }

    private function approvalError(TpcCertificateApplication $application): ?string
    {
        try {
            CertificateWorkflow::approve($this->registrar, $application);
        } catch (ValidationException $exception) {
            return $exception->getMessage();
        }

        return null;
    }
}
