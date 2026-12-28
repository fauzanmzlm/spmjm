<?php

namespace Tests\Feature;

use App\Filament\Resources\TpcCertificateApplications\Pages\ViewTpcCertificateApplication;
use App\Filament\Resources\TpcCertificateApplications\TpcCertificateApplicationResource;
use App\Models\Facility;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Models\TpcQuota;
use App\Models\User;
use App\Support\PaymentLedger;
use App\Support\Tpc\CertificateRegister;
use App\Support\Tpc\CertificateWorkflow;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TpcCertificateViewTest extends TestCase
{
    use RefreshDatabase;

    private const ACTIONS = [
        'kemaskiniBorang', 'ubahBorang', 'padam', 'bayar', 'cetakKad', 'lihatKad', 'lihatSurat',
        'rekodSemakan', 'pulangkan', 'lengkap', 'janaSijil', 'tutup',
        'sahkan', 'kembalikan', 'tidakSahkan',
    ];

    private Facility $hospital;

    /**
     * @var array<string, User>
     */
    private array $users;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-01-04 09:00:00');
        config(['livewire.temporary_file_upload.cleanup' => false, 'spmjm.tpc.payment_simulation' => true]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->hospital = Facility::factory()->privateHospital()->create(['name' => 'Hospital Seri Damai']);
        TpcQuota::factory()->for($this->hospital)->create();
        $this->users = [
            'fasiliti' => User::factory()->facilityUser($this->hospital)->create(['name' => 'Pegawai Hospital']),
            'unit_tpc' => User::factory()->unitTpc()->create(['name' => 'Pegawai Unit']),
            'pendaftar' => User::factory()->registrar()->create(['name' => 'Puan Pendaftar']),
            'admin' => User::factory()->create(['role' => 'admin']),
            'auditor' => User::factory()->create(['role' => 'auditor']),
        ];
    }

    /**
     * Actions each role may take in each status. Whoever may open the card and letter is offered them.
     *
     * @return array<string, array{0: string, 1: array<string, list<string>>}>
     */
    public static function actionsByStatus(): array
    {
        $documents = ['lihatKad', 'lihatSurat'];
        $nobody = ['fasiliti' => [], 'unit_tpc' => [], 'pendaftar' => [], 'admin' => [], 'auditor' => []];

        return [
            'draf' => ['draf', ['fasiliti' => ['kemaskiniBorang', 'padam']]],
            'menunggu bayaran RM50' => ['menunggu_bayaran_proses', [...$nobody, 'fasiliti' => ['ubahBorang', 'padam', 'bayar'], 'unit_tpc' => ['tutup']]],
            'menunggu semakan' => ['menunggu_semakan', [...$nobody, 'unit_tpc' => ['rekodSemakan', 'pulangkan', 'lengkap', 'tutup']]],
            'tidak lengkap' => ['tidak_lengkap', [...$nobody, 'fasiliti' => ['kemaskiniBorang'], 'unit_tpc' => ['tutup']]],
            'menunggu bayaran RM70' => ['menunggu_bayaran_sijil', [...$nobody, 'fasiliti' => ['bayar'], 'unit_tpc' => ['pulangkan', 'tutup']]],
            'menunggu sijil dijana' => ['menunggu_sijil', [
                ...$nobody,
                'unit_tpc' => [...$documents, 'pulangkan', 'janaSijil', 'tutup'],
                'pendaftar' => $documents,
                'admin' => $documents,
            ]],
            'menunggu pengesahan' => ['menunggu_pengesahan', [
                ...$nobody,
                'unit_tpc' => $documents,
                'pendaftar' => [...$documents, 'sahkan', 'kembalikan', 'tidakSahkan'],
                'admin' => $documents,
            ]],
            'selesai' => ['selesai', [
                'fasiliti' => ['cetakKad', 'lihatSurat'],
                'unit_tpc' => $documents,
                'pendaftar' => $documents,
                'admin' => $documents,
                'auditor' => [],
            ]],
            'tidak disahkan' => ['tidak_disahkan', $nobody],
            'ditutup' => ['ditutup', $nobody],
        ];
    }

    /**
     * @param  array<string, list<string>>  $expected
     */
    #[DataProvider('actionsByStatus')]
    public function test_each_role_sees_only_its_actions_in_each_status(string $status, array $expected): void
    {
        $application = $this->applicationIn($status);

        foreach ($expected as $role => $visible) {
            $page = $this->open($role, $application);

            foreach (self::ACTIONS as $action) {
                in_array($action, $visible, true)
                    ? $page->assertActionVisible($action)
                    : $page->assertActionHidden($action);
            }
        }
    }

    public function test_renewal_needs_no_confirmation_from_the_home_board(): void
    {
        $renewal = $this->renewalIn('menunggu_semakan');

        $this->open('unit_tpc', $renewal)
            ->assertActionHidden('rekodSemakan')
            ->assertDontSee('Good Standing')
            ->callAction('lengkap')
            ->assertNotified('Permohonan lengkap. Fasiliti diminta membayar RM70.00');

        $this->assertSame('menunggu_bayaran_sijil', $renewal->fresh()->status);
    }

    /**
     * @return array<string, array{0: string, 1: string|null}>
     */
    public static function currentSteps(): array
    {
        return [
            'draf' => ['draf', '01'],
            'menunggu bayaran RM50' => ['menunggu_bayaran_proses', '02'],
            'menunggu semakan' => ['menunggu_semakan', '04'],
            'tidak lengkap' => ['tidak_lengkap', '04'],
            'menunggu bayaran RM70' => ['menunggu_bayaran_sijil', '05'],
            'menunggu sijil dijana' => ['menunggu_sijil', '06'],
            'menunggu pengesahan' => ['menunggu_pengesahan', '07'],
            'belum dicetak' => ['selesai', '08'],
        ];
    }

    #[DataProvider('currentSteps')]
    public function test_steps_show_progress(string $status, string $current): void
    {
        $html = $this->open('fasiliti', $this->applicationIn($status))->html();

        $this->assertSame(['01', '02', '03', '04', '05', '06', '07', '08'], $this->findAll('/data-step="(\d\d)"/', $html));
        $this->assertSame([$current], $this->findAll('/data-step="(\d\d)"\s+aria-current="step"/', $html));
    }

    public function test_steps_are_all_complete_once_the_card_is_printed_and_stop_where_an_application_ended(): void
    {
        $done = $this->applicationIn('selesai');
        CertificateWorkflow::markPrinted($this->users['fasiliti'], $done);
        $html = $this->open('fasiliti', $done)->html();
        $this->assertSame([], $this->findAll('/data-step="(\d\d)"\s+aria-current="step"/', $html));
        $this->assertSame(8, substr_count($html, ' selesai</span>'));

        // Closed during the review: the later steps never took place.
        $closed = $this->applicationIn('menunggu_semakan');
        CertificateWorkflow::close($this->users['unit_tpc'], $closed, 'Jururawat menarik diri.');
        $html = $this->open('fasiliti', $closed)->assertSee('Jururawat menarik diri.')->html();
        $this->assertSame([], $this->findAll('/data-step="(\d\d)"\s+aria-current="step"/', $html));
        $this->assertSame(3, substr_count($html, ' selesai</span>'));
    }

    public function test_criteria_warnings_are_shown_to_the_ministry_only(): void
    {
        $application = $this->applicationIn('menunggu_semakan');
        $application->update(['form_data' => [...$application->form_data, 'pengalaman_tahun' => 1]]);
        $warning = 'Pengalaman klinikal 1 tahun. Kriteria: sekurang-kurangnya 3 tahun.';

        foreach (['unit_tpc', 'pendaftar', 'admin', 'auditor'] as $role) {
            $this->open($role, $application)->assertSee($warning);
        }

        $this->open('fasiliti', $application)->assertDontSee('Kriteria: sekurang-kurangnya');
    }

    public function test_unit_records_what_it_received_before_the_application_is_complete(): void
    {
        $application = $this->applicationIn('menunggu_semakan', reviewed: false);

        $this->open('unit_tpc', $application)
            ->assertSee('Belum direkod')
            ->callAction('lengkap')
            ->assertNotified('Rekod semakan belum lengkap');
        $this->assertSame('menunggu_semakan', $application->fresh()->status);

        $this->open('unit_tpc', $application)
            ->callAction('rekodSemakan', [
                'review_data' => ['vor_received_on' => '2026-12-01', 'exam_outcome' => 'lulus', 'exam_passed_on' => '2026-10-20'],
                'review_attachments' => ['vor' => [UploadedFile::fake()->create('VOR asal.pdf', 20, 'application/pdf')]],
            ])
            ->assertHasNoFormErrors()
            ->assertNotified('Semakan direkod');

        $application->refresh();
        $this->assertSame(['2026-12-01', 'lulus'], [$application->review_data['vor_received_on'], $application->review_data['exam_outcome']]);
        $this->assertSame(['VOR asal.pdf'], array_values($application->review_attachment_names['vor']));
        $this->assertStringStartsWith("tpc/sijil/{$application->id}/semakan/", $application->review_attachments['vor'][0]);

        // The rest arrives later; what was recorded stays.
        $this->open('unit_tpc', $application)
            ->mountAction('rekodSemakan')
            ->assertSchemaStateSet(['review_data.vor_received_on' => '2026-12-01'])
            ->fillForm([
                'review_data.vot_received_on' => '2026-12-02',
                'review_data.good_standing_received_on' => '2026-12-03',
                'review_attachments.vot' => [UploadedFile::fake()->create('VOT.pdf', 20, 'application/pdf')],
                'review_attachments.good_standing' => [UploadedFile::fake()->create('GS.pdf', 20, 'application/pdf')],
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors();
        $this->assertSame(['VOR asal.pdf'], array_values($application->fresh()->review_attachment_names['vor']));

        $this->open('unit_tpc', $application)
            ->callAction('lengkap')
            ->assertNotified('Permohonan lengkap. Fasiliti diminta membayar RM70.00');
        $this->assertSame('menunggu_bayaran_sijil', $application->fresh()->status);
    }

    public function test_facility_sees_that_the_home_board_replied_but_gets_no_copies(): void
    {
        $application = $this->applicationIn('menunggu_semakan');

        $this->open('fasiliti', $application)
            ->assertSee('Tarikh VOR Diterima')
            ->assertSee('02/11/2026')
            ->assertDontSee(route('tpc.certificate.attachment', [$application, 'vor', 0]));
        $this->open('unit_tpc', $application)->assertSee(route('tpc.certificate.attachment', [$application, 'vor', 0]));
    }

    public function test_unit_returns_or_closes_only_with_a_reason(): void
    {
        foreach (['pulangkan' => 'tidak_lengkap', 'tutup' => 'ditutup'] as $action => $status) {
            $application = $this->applicationIn('menunggu_semakan');

            $this->open('unit_tpc', $application)->callAction($action, ['reason' => '  '])->assertHasFormErrors(['reason']);
            $this->assertSame('menunggu_semakan', $application->fresh()->status);

            $this->open('unit_tpc', $application)->callAction($action, ['reason' => 'Transkrip tidak jelas.'])->assertHasNoFormErrors();
            $this->assertSame($status, $application->fresh()->status);

            foreach (['fasiliti', 'unit_tpc'] as $role) {
                $this->open($role, $application->fresh())->assertSee('Transkrip tidak jelas.');
            }
        }
    }

    public function test_generating_is_refused_with_the_reason_when_the_quota_has_ended(): void
    {
        $application = $this->applicationIn('menunggu_sijil');
        TpcQuota::query()->update(['expires_on' => '2027-01-03']);

        $this->open('unit_tpc', $application)
            ->callAction('janaSijil')
            ->assertNotified('Tiada kuota JTWA aktif. Mohon kuota dahulu.');

        $this->assertSame('menunggu_sijil', $application->fresh()->status);
    }

    public function test_registrar_sees_what_the_certificate_will_say_before_approving(): void
    {
        $application = $this->applicationIn('menunggu_pengesahan');

        $this->open('pendaftar', $application)
            ->mountAction('sahkan')
            ->assertMountedActionModalSee("Sahkan sijil TPC untuk {$application->nurse_name}?")
            ->assertMountedActionModalSee('Hospital Seri Damai')
            ->assertMountedActionModalSee('04/01/2027 hingga 03/01/2028')
            ->assertMountedActionModalSee('Nombor TPC baharu akan diberikan.')
            ->callMountedAction()
            ->assertNotified('Sijil TPC disahkan');

        $this->assertSame('selesai', $application->fresh()->status);
        $this->open('fasiliti', $application->fresh())
            ->assertSee($application->fresh()->certificate->tpc_no)
            ->assertSee('04/01/2027 hingga 03/01/2028');
    }

    public function test_send_back_note_is_hidden_from_the_facility(): void
    {
        $application = $this->applicationIn('menunggu_pengesahan');

        $this->open('pendaftar', $application)
            ->callAction('kembalikan', ['reason' => 'Semak ejaan nama.'])
            ->assertNotified('Sijil dikembalikan kepada Unit TPC');
        $this->assertSame('menunggu_sijil', $application->fresh()->status);

        $this->open('unit_tpc', $application->fresh())->assertSee('Dikembalikan oleh Pendaftar 04/01/2027')->assertSee('Semak ejaan nama.');
        $page = $this->open('fasiliti', $application->fresh())->assertDontSee('Dikembalikan')->assertDontSee('Semak ejaan nama.');
        $this->assertStringNotContainsString('Semak ejaan nama.', json_encode($page->snapshot));
    }

    public function test_rejection_and_its_reason_are_shown_to_the_facility(): void
    {
        $application = $this->applicationIn('menunggu_pengesahan');

        $this->open('pendaftar', $application)
            ->callAction('tidakSahkan', ['reason' => 'Dokumen meragukan.'])
            ->assertNotified('Sijil TPC tidak disahkan');

        $this->open('fasiliti', $application->fresh())->assertSee('Tidak disahkan')->assertSee('Dokumen meragukan.');
    }

    public function test_action_on_an_application_already_handled_elsewhere_changes_nothing(): void
    {
        $application = $this->applicationIn('menunggu_pengesahan');
        $openTab = $this->open('pendaftar', $application)->mountAction('sahkan');

        CertificateWorkflow::reject($this->users['pendaftar'], $application->fresh(), 'Dokumen meragukan.');
        $openTab->callMountedAction();

        $this->assertSame('tidak_disahkan', $application->fresh()->status);
        $this->assertSame(0, TpcCertificate::query()->count());
    }

    public function test_facility_corrects_or_withdraws_before_paying(): void
    {
        $application = $this->applicationIn('menunggu_bayaran_proses');

        $this->open('fasiliti', $application)
            ->callAction('ubahBorang')
            ->assertRedirect(TpcCertificateApplicationResource::getUrl('edit', ['record' => $application]));
        $this->assertSame('draf', $application->fresh()->status);

        $this->open('fasiliti', $application->fresh())
            ->callAction('padam')
            ->assertRedirect(TpcCertificateApplicationResource::listUrl('NT'));
        $this->assertModelMissing($application);
    }

    public function test_bills_and_receipts_are_listed_with_their_status(): void
    {
        $application = $this->applicationIn('menunggu_bayaran_proses');
        $bill = $application->payments()->sole();

        $this->open('fasiliti', $application)
            ->assertActionHasUrl('bayar', TpcCertificateApplicationResource::getUrl('bayar', ['record' => $application]))
            ->assertSee($bill->bill_no)
            ->assertSee('RM50.00')
            ->assertSee('Belum dibayar')
            ->assertSee(route('tpc.certificate.payment', [$application, $bill]));

        CertificateWorkflow::confirmPayment($this->users['fasiliti'], $application, 'TPC-PROSES', 'simulasi');

        $this->open('unit_tpc', $application)
            ->assertSee($bill->fresh()->receipt_no)
            ->assertSee('Dibayar 04/01/2027')
            ->assertSee('Simulasi');
    }

    public function test_facility_is_told_when_online_payment_is_not_available(): void
    {
        config(['spmjm.tpc.payment_simulation' => false]);
        $application = $this->applicationIn('menunggu_bayaran_proses');

        $this->open('fasiliti', $application)->assertActionHidden('bayar')->assertSee('Pembayaran dalam talian belum tersedia');
        $this->open('unit_tpc', $application)->assertDontSee('Pembayaran dalam talian belum tersedia');
    }

    public function test_auditor_sees_a_masked_passport_and_no_download_links(): void
    {
        $application = $this->applicationIn('menunggu_semakan', attributes: ['passport_no' => 'P1234567A']);

        $this->open('unit_tpc', $application)
            ->assertSee('P1234567A')
            ->assertSee('Lampiran (10/10)')
            ->assertSee(route('tpc.certificate.attachment', [$application, 'pasport', 0]));

        $page = $this->open('auditor', $application)
            ->assertSee('***4567')
            ->assertSee('Fail pasport.pdf')
            ->assertDontSee('/lampiran/');
        $this->assertStringNotContainsString('P1234567A', $page->html().json_encode($page->snapshot));
    }

    public function test_older_certificate_is_shown_for_the_unit_to_verify(): void
    {
        $application = $this->applicationIn('menunggu_semakan', renewal: true);

        $this->open('unit_tpc', $application)
            ->assertSee('Sijil Terdahulu')
            ->assertSee('T4321')
            ->assertSee('Diisi oleh fasiliti. Sahkan dengan salinan kad TPC lama.');
    }

    public function test_renewal_shows_the_certificate_it_follows(): void
    {
        $this->open('unit_tpc', $this->renewalIn('menunggu_semakan'))
            ->assertSee('Sijil Terdahulu')
            ->assertSee('01/03/2026 hingga 28/02/2027')
            ->assertDontSee('Diisi oleh fasiliti.');
    }

    public function test_cancelled_certificate_can_no_longer_be_printed_by_the_facility(): void
    {
        $application = $this->applicationIn('selesai');
        CertificateRegister::cancel($this->users['unit_tpc'], $application->certificate, '2027-01-04', 'Tamat perkhidmatan.');

        $this->open('fasiliti', $application->fresh())
            ->assertActionHidden('cetakKad')
            ->assertActionHidden('lihatSurat')
            ->assertSee('Dibatalkan 04/01/2027')
            ->assertSee('Tamat perkhidmatan.');
        $this->open('unit_tpc', $application->fresh())->assertActionVisible('lihatKad');
    }

    public function test_history_names_the_step_the_person_and_the_time(): void
    {
        $application = $this->applicationIn('menunggu_semakan');
        $this->travelTo('2027-01-05 10:30:00');
        CertificateWorkflow::returnIncomplete($this->users['unit_tpc'], $application, 'Transkrip tiada.');

        $this->open('fasiliti', $application)
            ->assertSee('BF-SJ-TPC-NT-04')
            ->assertSee('Permohonan tidak lengkap')
            ->assertSee('Pegawai Unit')
            ->assertSee('05/01/2027 10:30');
    }

    public function test_page_is_closed_to_other_facilities_and_drafts_to_the_ministry(): void
    {
        $url = TpcCertificateApplicationResource::getUrl('view', ['record' => $this->applicationIn('draf')]);
        $stranger = User::factory()->facilityUser(Facility::factory()->privateHospital()->create())->create();

        $this->actingAs($stranger)->get($url)->assertNotFound();
        $this->actingAs($this->users['unit_tpc'])->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'hr']))->get($url)->assertNotFound();
        $this->actingAs($this->users['fasiliti'])->get($url)->assertOk();
    }

    public function test_certificate_cancelled_before_printing_has_no_step_left(): void
    {
        $application = $this->applicationIn('selesai');
        CertificateRegister::cancel($this->users['unit_tpc'], $application->certificate, '2027-01-04', 'Tamat perkhidmatan.');

        $html = $this->open('fasiliti', $application->fresh())->html();

        $this->assertSame([], $this->findAll('/data-step="(\d\d)"\s+aria-current="step"/', $html));
        $this->assertSame(7, substr_count($html, ' selesai</span>'));
    }

    /**
     * Anyone who knows a passport number could otherwise look up a nurse of another facility.
     */
    public function test_facility_does_not_learn_the_number_of_a_nurse_it_never_certified(): void
    {
        TpcNurse::factory()->create(['passport_no' => 'P1234567A', 'nationality' => 'Filipina', 'tpc_no' => 'T7001']);
        $application = $this->applicationIn('menunggu_semakan', attributes: ['passport_no' => 'P1234567A']);

        $this->open('fasiliti', $application)->assertDontSee('T7001');
        $this->open('unit_tpc', $application)->assertSee('T7001');
    }

    /**
     * An application that got to this status through the workflow's own bills and certificate.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function applicationIn(string $status, bool $reviewed = true, bool $renewal = false, array $attributes = []): TpcCertificateApplication
    {
        $factory = TpcCertificateApplication::factory()->for($this->hospital)->ready();
        $factory = $reviewed && ! $renewal ? $factory->reviewed() : $factory;
        $factory = $renewal ? $factory->renewal() : $factory;

        return $this->bringTo($status, $factory->create($attributes));
    }

    private function renewalIn(string $status): TpcCertificateApplication
    {
        $nurse = TpcNurse::factory()->create();
        TpcCertificate::factory()->for($nurse, 'nurse')->for($this->hospital)->startingOn('2026-03-01')->create();

        return $this->bringTo($status, TpcCertificateApplication::factory()->for($this->hospital)->renewal($nurse)->ready()->create());
    }

    private function bringTo(string $status, TpcCertificateApplication $application): TpcCertificateApplication
    {
        if ($status === 'draf') {
            return $application;
        }

        $isDone = $status === 'selesai';
        $application->update([
            'status' => $isDone ? 'menunggu_pengesahan' : $status,
            'reference_no' => "TPC-{$application->type}-2027-".str_pad((string) (8000 + $application->id), 4, '0', STR_PAD_LEFT),
            'submitted_at' => now(),
        ]);
        $fee = PaymentLedger::open($application, 'TPC-PROSES');

        if ($status !== 'menunggu_bayaran_proses') {
            PaymentLedger::settle($fee, $this->users['fasiliti'], 'simulasi');
        }

        if ($status === 'menunggu_bayaran_sijil') {
            PaymentLedger::open($application, 'TPC-SIJIL');
        }

        if ($isDone) {
            CertificateWorkflow::approve($this->users['pendaftar'], $application);
        }

        return $application;
    }

    private function open(string $role, TpcCertificateApplication $application): Testable
    {
        return Livewire::actingAs($this->users[$role])->test(ViewTpcCertificateApplication::class, ['record' => $application->id]);
    }

    /**
     * @return list<string>
     */
    private function findAll(string $pattern, string $html): array
    {
        preg_match_all($pattern, $html, $matches);

        return $matches[1];
    }
}
