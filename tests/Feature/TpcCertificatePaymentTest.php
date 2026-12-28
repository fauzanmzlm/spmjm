<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\TpcCertificateApplication;
use App\Models\TpcCertificateEvent;
use App\Models\TpcQuota;
use App\Models\User;
use App\Support\Tpc\CertificateWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TpcCertificatePaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $applicant;

    private User $unitTpc;

    private TpcCertificateApplication $application;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-01-04 09:00:00');

        $hospital = Facility::factory()->privateHospital()->create();
        TpcQuota::factory()->for($hospital)->create();
        $this->applicant = User::factory()->facilityUser($hospital)->create();
        $this->unitTpc = User::factory()->unitTpc()->create();

        $this->application = TpcCertificateApplication::factory()->for($hospital)->ready()->reviewed()->create();
        CertificateWorkflow::submit($this->applicant, $this->application);
    }

    public function test_paying_rm50_attaches_the_receipt_and_notifies_unit_tpc(): void
    {
        $this->assertSame('TPC-PROSES', CertificateWorkflow::duePayment($this->application)->code);

        CertificateWorkflow::confirmPayment($this->applicant, $this->application, 'TPC-PROSES', 'simulasi');

        $receipt = $this->application->payments()->sole()->receipt_no;
        $this->assertSame('menunggu_semakan', $this->application->status);
        $this->assertNull(CertificateWorkflow::duePayment($this->application));
        $this->assertSame(
            [['01', 'Permohonan dihantar'], ['02', 'Bayaran RM50.00 diterima'], ['03', "Resit {$receipt} dilampirkan"]],
            $this->history(),
        );
        $this->assertSame(['Permohonan TPC untuk disemak'], $this->notificationsOf($this->unitTpc));
        $this->assertSame([], $this->notificationsOf($this->applicant));
    }

    public function test_paying_rm70_sends_it_to_certificate_generation(): void
    {
        CertificateWorkflow::confirmPayment($this->applicant, $this->application, 'TPC-PROSES', 'simulasi');
        CertificateWorkflow::complete($this->unitTpc, $this->application);
        CertificateWorkflow::confirmPayment($this->applicant, $this->application, 'TPC-SIJIL', 'simulasi');

        $this->assertSame('menunggu_sijil', $this->application->status);
        $this->assertContains(['05', 'Bayaran RM70.00 diterima'], $this->history());
        $this->assertContains('Bayaran diterima, sijil TPC boleh dijana', $this->notificationsOf($this->unitTpc));
    }

    public function test_paying_from_an_old_page_does_not_pay_the_next_bill(): void
    {
        CertificateWorkflow::confirmPayment($this->applicant, $this->application, 'TPC-PROSES', 'simulasi');
        $this->assertRefused('menunggu_semakan');

        CertificateWorkflow::complete($this->unitTpc, $this->application);
        $this->assertRefused('menunggu_bayaran_sijil');

        $this->assertSame(1, $this->application->payments()->whereNotNull('paid_at')->count());
    }

    public function test_failed_payment_keeps_the_application_waiting_and_can_be_retried(): void
    {
        CertificateWorkflow::failPayment($this->applicant, $this->application, 'TPC-PROSES');

        $this->assertSame('menunggu_bayaran_proses', $this->application->status);
        $this->assertSame(1, $this->application->payments()->sole()->failed_attempts);
        $this->assertContains(['02', 'Bayaran RM50.00 tidak berjaya'], $this->history());

        CertificateWorkflow::confirmPayment($this->applicant, $this->application, 'TPC-PROSES', 'simulasi');
        $this->assertSame('menunggu_semakan', $this->application->status);
    }

    public function test_only_the_facility_itself_pays(): void
    {
        $stranger = User::factory()->facilityUser(Facility::factory()->privateHospital()->create())->create();

        foreach ([$stranger, $this->unitTpc] as $user) {
            $this->assertFalse(CertificateWorkflow::canPay($user, $this->application));

            try {
                CertificateWorkflow::confirmPayment($user, $this->application, 'TPC-PROSES', 'simulasi');
                $this->fail('An outsider paid.');
            } catch (HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }
        }

        $this->assertTrue(CertificateWorkflow::canPay($this->applicant, $this->application));
    }

    private function assertRefused(string $expectedStatus): void
    {
        foreach (['confirmPayment' => ['simulasi'], 'failPayment' => []] as $change => $arguments) {
            try {
                CertificateWorkflow::{$change}($this->applicant, $this->application, 'TPC-PROSES', ...$arguments);
                $this->fail("{$change} from an old page went through.");
            } catch (ValidationException $exception) {
                $this->assertSame('Permohonan ini telah dikemas kini. Muat semula halaman.', $exception->getMessage());
            }
        }

        $this->assertSame($expectedStatus, $this->application->fresh()->status);
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private function history(): array
    {
        return $this->application->events()->orderBy('id')->get()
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
