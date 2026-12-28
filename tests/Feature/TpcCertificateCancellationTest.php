<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Models\TpcQuota;
use App\Models\User;
use App\Support\Tpc\CertificateEligibility;
use App\Support\Tpc\CertificatePresenter;
use App\Support\Tpc\CertificateRegister;
use App\Support\Tpc\CertificateSlots;
use App\Support\Tpc\CertificateWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TpcCertificateCancellationTest extends TestCase
{
    use RefreshDatabase;

    private Facility $hospital;

    private User $applicant;

    private User $unitTpc;

    private TpcNurse $nurse;

    private TpcCertificate $certificate;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2026-12-15 09:00:00');

        $this->hospital = Facility::factory()->privateHospital()->create();
        TpcQuota::factory()->for($this->hospital)->create();
        $this->applicant = User::factory()->facilityUser($this->hospital)->create();
        $this->unitTpc = User::factory()->unitTpc()->create();
        $this->nurse = TpcNurse::factory()->create(['passport_no' => 'P1234567A']);
        $this->certificate = TpcCertificate::factory()->for($this->hospital)->for($this->nurse, 'nurse')->startingOn('2026-01-10')->create();
    }

    public function test_cancelling_also_ends_the_next_certificate(): void
    {
        $next = TpcCertificate::factory()->for($this->hospital)->for($this->nurse, 'nurse')->startingOn('2027-01-10')->create();
        $other = TpcCertificate::factory()->for($this->hospital)->create();
        $this->assertSame(2, CertificateSlots::for($this->hospital)->used);

        CertificateRegister::cancel($this->unitTpc, $this->certificate, '2026-12-10', ' Tamat perkhidmatan. ');

        foreach ([$this->certificate, $next->fresh()] as $certificate) {
            $this->assertSame(['dibatalkan', '2026-12-10', 'Tamat perkhidmatan.', $this->unitTpc->id], [
                $certificate->status(), $certificate->cancelled_on->toDateString(), $certificate->cancelled_reason, $certificate->cancelled_by,
            ]);
        }

        $this->assertNull($other->fresh()->cancelled_on);
        $this->assertSame(1, CertificateSlots::for($this->hospital)->used);
        $this->assertSame(['Sijil TPC dibatalkan'], $this->applicant->notifications()->get()->pluck('data.title')->all());
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function runningStatuses(): array
    {
        return [
            'menunggu RM50' => ['menunggu_bayaran_proses', '02'],
            'semakan' => ['menunggu_semakan', '04'],
            'tidak lengkap' => ['tidak_lengkap', '04'],
            'menunggu RM70' => ['menunggu_bayaran_sijil', '05'],
            'menunggu sijil' => ['menunggu_sijil', '06'],
            'menunggu pengesahan' => ['menunggu_pengesahan', '07'],
        ];
    }

    #[DataProvider('runningStatuses')]
    public function test_cancelling_closes_a_running_renewal(string $status, string $step): void
    {
        $renewal = TpcCertificateApplication::factory()->for($this->hospital)->renewal($this->nurse)->ready()->withStatus($status)->create();

        CertificateRegister::cancel($this->unitTpc, $this->certificate, '2026-12-15', 'Tamat perkhidmatan.');

        $renewal->refresh();
        $this->assertSame(['ditutup', 'Sijil dibatalkan: Tamat perkhidmatan.'], [$renewal->status, $renewal->outcome_reason]);
        $this->assertSame([$step, 'Permohonan ditutup'], [$renewal->events()->sole()->step, $renewal->events()->sole()->action]);
        $this->assertSame(0, CertificateSlots::for($this->hospital)->used);
    }

    public function test_another_hospital_may_apply_once_the_certificate_is_cancelled(): void
    {
        $newHospital = Facility::factory()->privateHospital()->create();
        TpcQuota::factory()->for($newHospital)->create();
        $application = TpcCertificateApplication::factory()->for($newHospital)->ready(['pasport' => 'P1234567A'])->create();
        $applicant = User::factory()->facilityUser($newHospital)->create();

        try {
            CertificateWorkflow::submit($applicant, $application);
            $this->fail('The nurse is still certified elsewhere.');
        } catch (ValidationException) {
        }

        CertificateRegister::cancel($this->unitTpc, $this->certificate, '2026-12-15', 'Tamat perkhidmatan.');
        CertificateWorkflow::submit($applicant, $application);

        $this->assertSame('menunggu_bayaran_proses', $application->status);
    }

    public function test_cancelling_only_the_next_certificate_keeps_the_running_one(): void
    {
        $next = TpcCertificate::factory()->for($this->hospital)->for($this->nurse, 'nurse')->startingOn('2027-01-10')->create();

        CertificateRegister::cancel($this->unitTpc, $next, '2026-12-15', 'Tidak meneruskan khidmat.');

        $this->assertSame(['sah', 'dibatalkan'], [$this->certificate->fresh()->status(), $next->status()]);
        $this->assertTrue(CertificateEligibility::canRenew($this->applicant, $this->certificate->fresh()));
        $this->assertFalse(CertificateEligibility::canRenew($this->applicant, $next));

        $this->travelTo('2026-12-16 09:00:00');
        $renewal = CertificateWorkflow::start($this->applicant, 'RT', $this->nurse);
        $this->assertSame('10/01/2026 hingga 09/01/2027', (new CertificatePresenter($renewal, $this->applicant))->previousCertificate()['facts']['Sah']);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function badInput(): array
    {
        return [
            'tiada sebab' => ['2026-12-15', ' ', 'reason'],
            'masa hadapan' => ['2026-12-16', 'Tamat', 'cancelled_on'],
            'sebelum sijil bermula' => ['2026-01-09', 'Tamat', 'cancelled_on'],
            'bukan tarikh' => ['semalam lagi', 'Tamat', 'cancelled_on'],
        ];
    }

    #[DataProvider('badInput')]
    public function test_cancellation_needs_a_reason_and_a_sensible_date(string $date, string $reason, string $field): void
    {
        try {
            CertificateRegister::cancel($this->unitTpc, $this->certificate, $date, $reason);
            $this->fail('The cancellation went through.');
        } catch (ValidationException $exception) {
            $this->assertSame([$field], array_keys($exception->errors()));
        }

        $this->assertNull($this->certificate->fresh()->cancelled_on);
    }

    public function test_only_the_tpc_unit_cancels_and_only_once(): void
    {
        foreach ([$this->applicant, User::factory()->registrar()->create()] as $user) {
            $this->assertFalse(CertificateRegister::canCancel($user, $this->certificate));

            try {
                CertificateRegister::cancel($user, $this->certificate, '2026-12-15', 'Tamat');
                $this->fail("{$user->role} cancelled a certificate.");
            } catch (HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }
        }

        $openedInAnotherTab = $this->certificate->fresh();
        $this->assertTrue(CertificateRegister::canCancel($this->unitTpc, $this->certificate));
        CertificateRegister::cancel($this->unitTpc, $this->certificate, '2026-12-10', 'Tamat perkhidmatan.');
        $this->assertFalse(CertificateRegister::canCancel($this->unitTpc, $this->certificate));

        try {
            CertificateRegister::cancel($this->unitTpc, $openedInAnotherTab, '2026-12-15', 'Sebab lain.');
            $this->fail('A cancelled certificate was cancelled again.');
        } catch (ValidationException $exception) {
            $this->assertSame('Sijil ini telah dikemas kini. Muat semula halaman.', $exception->getMessage());
        }

        $this->assertSame('Tamat perkhidmatan.', $this->certificate->fresh()->cancelled_reason);
    }
}
