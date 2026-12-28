<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcCertificateEvent;
use App\Models\TpcNurse;
use App\Models\TpcQuota;
use App\Models\User;
use App\Support\Tpc\CertificateWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TpcCertificateApprovalTest extends TestCase
{
    use RefreshDatabase;

    private Facility $hospital;

    private TpcQuota $quota;

    private User $applicant;

    private User $unitTpc;

    private User $registrar;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2026-12-15 09:00:00');
        config(['spmjm.tpc.first_number' => 1]);

        $this->hospital = Facility::factory()->privateHospital()->create();
        $this->quota = TpcQuota::factory()->for($this->hospital)->create();
        $this->applicant = User::factory()->facilityUser($this->hospital)->create();
        $this->unitTpc = User::factory()->unitTpc()->create();
        $this->registrar = User::factory()->registrar()->create(['name' => 'Pendaftar Pertama']);
    }

    public function test_generating_sends_the_draft_to_the_registrar(): void
    {
        $application = $this->applicationIn('menunggu_sijil');

        CertificateWorkflow::generate($this->unitTpc, $application);

        $this->assertSame('menunggu_pengesahan', $application->status);
        $this->assertSame([['06', 'Sijil dijana untuk pengesahan']], $this->history($application));
        $this->assertSame(['Sijil TPC untuk disahkan'], $this->notificationsOf($this->registrar));
        $this->assertSame(0, TpcCertificate::query()->count());
    }

    public function test_quota_is_checked_again_at_generation(): void
    {
        $application = $this->applicationIn('menunggu_sijil');
        $this->quota->update(['expires_on' => '2026-12-14']);

        $this->assertSame('Tiada kuota JTWA aktif. Mohon kuota dahulu.', $this->refusal(fn () => CertificateWorkflow::generate($this->unitTpc, $application)));
        $this->assertSame('menunggu_sijil', $application->fresh()->status);

        TpcQuota::factory()->for($this->hospital)->create();
        CertificateWorkflow::generate($this->unitTpc, $application);
        $this->assertSame('menunggu_pengesahan', $application->status);
    }

    public function test_approval_issues_certificate_card_and_letter(): void
    {
        $application = $this->applicationIn('menunggu_pengesahan', ['nama' => 'Maria Santos', 'pasport' => 'P1234567A']);

        CertificateWorkflow::approve($this->registrar, $application);
        $this->registrar->update(['name' => 'Pendaftar Kedua']);

        $certificate = $application->certificate;
        $this->assertSame('selesai', $application->status);
        $this->assertSame(
            ['T0001', '2026-12-15', '2027-12-14', '2026-12-15', 'Pendaftar Pertama', 32],
            [
                $certificate->tpc_no, $certificate->starts_on->toDateString(), $certificate->expires_on->toDateString(),
                $certificate->issued_on->toDateString(), $certificate->registrar_name, strlen($certificate->verification_token),
            ],
        );
        $this->assertSame(
            ['T0001', 'Maria Santos', 'P1234567A', 'Filipina', '1992-03-10', '2026-12-15'],
            [
                $certificate->nurse->tpc_no, $certificate->nurse->name, $certificate->nurse->passport_no, $certificate->nurse->nationality,
                $certificate->nurse->birth_date->toDateString(), $certificate->nurse->first_certified_on->toDateString(),
            ],
        );
        $this->assertTrue($application->nurse->is($certificate->nurse));
        Storage::disk('local')->assertExists([$certificate->card_path, $certificate->letter_path]);
        $this->assertSame([['07', 'Sijil disahkan']], $this->history($application));
        $this->assertSame(['Sijil TPC telah disahkan'], $this->notificationsOf($this->applicant));

        $next = $this->applicationIn('menunggu_pengesahan');
        CertificateWorkflow::approve($this->registrar, $next);
        $this->assertSame('T0002', $next->certificate->tpc_no);
    }

    public function test_nurse_keeps_the_number_after_renewal_and_after_moving_hospital(): void
    {
        $nurse = TpcNurse::factory()->create(['tpc_no' => 'T0007', 'first_certified_on' => '2026-01-10']);
        TpcCertificate::factory()->for($this->hospital)->for($nurse, 'nurse')->startingOn('2026-01-10')->create();
        $renewal = $this->applicationIn('menunggu_pengesahan', ['pasport' => 'P9999999Z', 'alamat_surat' => 'Alamat baharu'], $nurse);

        CertificateWorkflow::approve($this->registrar, $renewal);

        $this->assertSame(['T0007', '2027-01-10', '2028-01-09'], [
            $renewal->certificate->tpc_no, $renewal->certificate->starts_on->toDateString(), $renewal->certificate->expires_on->toDateString(),
        ]);
        $this->assertSame(['P9999999Z', 'Alamat baharu', '2026-01-10'], [
            $nurse->refresh()->passport_no, $nurse->mailing_address, $nurse->first_certified_on->toDateString(),
        ]);

        $this->travelTo('2028-02-01 09:00:00');
        $newHospital = Facility::factory()->privateHospital()->create();
        TpcQuota::factory()->for($newHospital)->create();
        $moved = TpcCertificateApplication::factory()->for($newHospital)->ready(['pasport' => 'P9999999Z'])->withStatus('menunggu_pengesahan')->create();

        CertificateWorkflow::approve($this->registrar, $moved);

        $this->assertSame(['T0007', $nurse->id, '2028-02-01'], [$moved->certificate->tpc_no, $moved->tpc_nurse_id, $moved->certificate->starts_on->toDateString()]);
        $this->assertSame(1, TpcNurse::query()->count());
    }

    public function test_legacy_renewal_keeps_the_old_number_and_first_date(): void
    {
        $application = TpcCertificateApplication::factory()->for($this->hospital)->renewal()->ready()->withStatus('menunggu_pengesahan')->create([
            'legacy_tpc_no' => 'T2468', 'legacy_expires_on' => '2027-01-31', 'legacy_first_certified_on' => '2024-02-01',
        ]);

        CertificateWorkflow::approve($this->registrar, $application);

        $this->assertSame(['T2468', '2027-02-01', '2024-02-01'], [
            $application->certificate->tpc_no, $application->certificate->starts_on->toDateString(), $application->nurse->first_certified_on->toDateString(),
        ]);
        $this->assertTrue($application->usesLegacyCertificate());
    }

    /**
     * The person may have been put on record by another application while this one was waiting.
     */
    public function test_approval_is_refused_when_the_passport_now_belongs_to_someone_else(): void
    {
        $nurse = TpcNurse::factory()->create();
        TpcCertificate::factory()->for($this->hospital)->for($nurse, 'nurse')->startingOn('2026-01-10')->create();
        $renewal = $this->applicationIn('menunggu_pengesahan', ['pasport' => 'P9999999Z'], $nurse);
        TpcNurse::factory()->create(['passport_no' => 'P9999999Z']);

        $this->assertSame('No. pasport ini sudah direkod untuk jururawat lain.', $this->refusal(fn () => CertificateWorkflow::approve($this->registrar, $renewal)));
        $this->assertSame(1, TpcCertificate::query()->count());
    }

    public function test_failed_file_write_issues_nothing(): void
    {
        $application = $this->applicationIn('menunggu_pengesahan');
        Storage::disk('local')->makeDirectory("{$application->storageDirectory()}/surat.pdf");

        $this->assertSame(
            'Surat tidak dapat disimpan, jadi sijil belum disahkan. Cuba lagi atau hubungi pentadbir sistem.',
            $this->refusal(fn () => CertificateWorkflow::approve($this->registrar, $application)),
        );

        $this->assertSame([0, 0, 'menunggu_pengesahan'], [TpcCertificate::query()->count(), TpcNurse::query()->count(), $application->fresh()->status]);
        $this->assertSame([], $this->notificationsOf($this->applicant));
    }

    public function test_registrar_can_send_back_for_correction(): void
    {
        $application = $this->applicationIn('menunggu_pengesahan');

        CertificateWorkflow::sendBack($this->registrar, $application, 'Semak ejaan nama.');

        $this->assertSame('menunggu_sijil', $application->status);
        $event = $application->events()->sole();
        $this->assertSame(['07', 'Dikembalikan kepada Unit TPC', 'Semak ejaan nama.', true], [$event->step, $event->action, $event->note, $event->is_internal]);
        $this->assertSame(['Sijil TPC dikembalikan oleh Pendaftar'], $this->notificationsOf($this->unitTpc));
        $this->assertSame([], $this->notificationsOf($this->applicant));
    }

    public function test_registrar_can_reject_and_the_facility_may_apply_again(): void
    {
        $application = $this->applicationIn('menunggu_pengesahan', ['pasport' => 'P1234567A']);

        CertificateWorkflow::reject($this->registrar, $application, 'Pendaftaran di negara asal digantung.');

        $this->assertSame(['tidak_disahkan', 'Pendaftaran di negara asal digantung.'], [$application->status, $application->outcome_reason]);
        $this->assertSame(['Sijil TPC tidak disahkan'], $this->notificationsOf($this->applicant));
        $this->assertSame(0, TpcCertificate::query()->count());

        $again = TpcCertificateApplication::factory()->for($this->hospital)->ready(['pasport' => 'P1234567A'])->create();
        CertificateWorkflow::submit($this->applicant, $again);
        $this->assertSame('menunggu_bayaran_proses', $again->status);
    }

    public function test_first_print_completes_the_last_step_once(): void
    {
        $application = $this->applicationIn('menunggu_pengesahan');
        $this->assertFalse(CertificateWorkflow::canMarkPrinted($this->applicant, $application));
        CertificateWorkflow::approve($this->registrar, $application);
        $this->assertTrue(CertificateWorkflow::canMarkPrinted($this->applicant, $application));

        CertificateWorkflow::markPrinted($this->applicant, $application);
        $this->travelTo('2026-12-20 10:00:00');
        CertificateWorkflow::markPrinted($this->applicant, $application);

        $this->assertSame('2026-12-15 09:00:00', $application->certificate->printed_at->toDateTimeString());
        $this->assertSame([['07', 'Sijil disahkan'], ['08', 'Kad TPC dicetak']], $this->history($application));
        $this->assertFalse(CertificateWorkflow::canMarkPrinted($this->applicant, $application->fresh()));
    }

    public function test_each_step_needs_the_right_role_and_status(): void
    {
        $waiting = $this->applicationIn('menunggu_pengesahan');
        $generating = $this->applicationIn('menunggu_sijil');

        foreach ([
            fn () => CertificateWorkflow::generate($this->registrar, $generating),
            fn () => CertificateWorkflow::approve($this->unitTpc, $waiting),
            fn () => CertificateWorkflow::approve($this->applicant, $waiting),
            fn () => CertificateWorkflow::sendBack($this->unitTpc, $waiting, 'x'),
            fn () => CertificateWorkflow::reject($this->unitTpc, $waiting, 'x'),
            fn () => CertificateWorkflow::markPrinted($this->unitTpc, $waiting),
        ] as $step) {
            try {
                $step();
                $this->fail('The wrong role was let through.');
            } catch (HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }
        }

        foreach ([
            fn () => CertificateWorkflow::generate($this->unitTpc, $waiting),
            fn () => CertificateWorkflow::approve($this->registrar, $generating),
            fn () => CertificateWorkflow::sendBack($this->registrar, $generating, 'x'),
            fn () => CertificateWorkflow::reject($this->registrar, $generating, 'x'),
            fn () => CertificateWorkflow::markPrinted($this->applicant, $waiting),
        ] as $step) {
            $this->assertSame('Permohonan ini telah dikemas kini. Muat semula halaman.', $this->refusal($step));
        }

        $this->assertSame('Nyatakan alasan.', $this->refusal(fn () => CertificateWorkflow::reject($this->registrar, $waiting, ' ')));
        $this->assertSame('Nyatakan alasan.', $this->refusal(fn () => CertificateWorkflow::sendBack($this->registrar, $waiting, ' ')));
    }

    /**
     * @param  array<string, mixed>  $formData
     */
    private function applicationIn(string $status, array $formData = [], ?TpcNurse $nurse = null): TpcCertificateApplication
    {
        $factory = TpcCertificateApplication::factory()->for($this->hospital);

        return ($nurse ? $factory->renewal($nurse) : $factory)->ready($formData)->withStatus($status)->create();
    }

    private function refusal(callable $step): ?string
    {
        try {
            $step();
        } catch (ValidationException $exception) {
            return $exception->getMessage();
        }

        return null;
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private function history(TpcCertificateApplication $application): array
    {
        return $application->events()->orderBy('id')->get()
            ->map(fn (TpcCertificateEvent $event): array => [$event->step, $event->action])
            ->all();
    }

    /**
     * @return list<string>
     */
    private function notificationsOf(User $user): array
    {
        return $user->notifications()->get()->pluck('data.title')->all();
    }
}
