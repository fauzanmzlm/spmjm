<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Payment;
use App\Models\TpcCertificateApplication;
use App\Models\TpcQuota;
use App\Models\User;
use App\Support\PaymentLedger;
use App\Support\Tpc\CertificateRegister;
use App\Support\Tpc\CertificateWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TpcCertificateFileTest extends TestCase
{
    use RefreshDatabase;

    private Facility $hospital;

    private User $applicant;

    private TpcCertificateApplication $application;

    private Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2026-12-15 09:00:00');

        $this->hospital = Facility::factory()->privateHospital()->create();
        TpcQuota::factory()->for($this->hospital)->create();
        $this->applicant = User::factory()->facilityUser($this->hospital)->create();
        $this->application = TpcCertificateApplication::factory()->for($this->hospital)->ready()->reviewed()->withStatus('menunggu_pengesahan')->create();
        $this->payment = PaymentLedger::open($this->application, 'TPC-PROSES');
        PaymentLedger::settle($this->payment, $this->applicant, 'simulasi');

        foreach ([...array_values($this->application->attachments), ...array_values($this->application->review_attachments)] as [$path]) {
            if (! str_ends_with($path, 'gambar.png')) {
                Storage::disk('local')->put($path, '%PDF-1.4');
            }
        }
    }

    /**
     * @return array<string, array{0: string, 1: array<string, int>}>
     */
    public static function downloads(): array
    {
        $all = ['lampiran' => 200, 'semakan' => 200, 'kad' => 200, 'surat' => 200, 'resit' => 200];
        $none = ['lampiran' => 403, 'semakan' => 403, 'kad' => 403, 'surat' => 403, 'resit' => 403];

        return [
            'fasiliti sendiri' => ['own', [...$all, 'semakan' => 403]],
            'fasiliti lain' => ['stranger', $none],
            'unit_tpc' => ['unit_tpc', $all],
            'pendaftar' => ['pendaftar', $all],
            'admin' => ['admin', $all],
            'juruaudit' => ['auditor', [...$none, 'resit' => 200]],
            'jururawat' => ['nurse', $none],
        ];
    }

    /**
     * @param  array<string, int>  $expected
     */
    #[DataProvider('downloads')]
    public function test_downloads_per_role(string $who, array $expected): void
    {
        CertificateWorkflow::approve(User::factory()->registrar()->create(), $this->application);

        $user = match ($who) {
            'own' => $this->applicant,
            'stranger' => User::factory()->facilityUser(Facility::factory()->privateHospital()->create())->create(),
            default => User::factory()->create(['role' => $who]),
        };

        $this->assertSame($expected, array_map(fn (string $url): int => $this->actingAs($user)->get($url)->getStatusCode(), $this->urls()));
    }

    public function test_nobody_downloads_without_logging_in(): void
    {
        foreach ($this->urls() as $url) {
            $this->get($url)->assertRedirect();
        }
    }

    public function test_facility_cannot_open_a_draft_card(): void
    {
        $unitTpc = User::factory()->unitTpc()->create();

        foreach (['card', 'letter'] as $file) {
            $url = route("tpc.certificate.{$file}", $this->application);
            $this->actingAs($this->applicant)->get($url)->assertForbidden();
            $this->actingAs($unitTpc)->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        }

        $this->application->update(['status' => 'menunggu_semakan']);
        $this->actingAs($unitTpc)->get(route('tpc.certificate.card', $this->application))->assertForbidden();
    }

    public function test_facility_cannot_print_a_cancelled_card(): void
    {
        $unitTpc = User::factory()->unitTpc()->create();
        CertificateWorkflow::approve(User::factory()->registrar()->create(), $this->application);
        CertificateRegister::cancel($unitTpc, $this->application->certificate, '2026-12-15', 'Tamat perkhidmatan.');

        foreach (['card', 'letter'] as $file) {
            $this->actingAs($this->applicant)->get(route("tpc.certificate.{$file}", $this->application))->assertForbidden();
            $this->actingAs($unitTpc)->get(route("tpc.certificate.{$file}", $this->application))->assertOk();
        }
    }

    public function test_first_opening_by_the_facility_records_the_print_once(): void
    {
        CertificateWorkflow::approve(User::factory()->registrar()->create(), $this->application);
        $card = route('tpc.certificate.card', $this->application);

        $this->actingAs(User::factory()->unitTpc()->create())->get($card)->assertOk();
        $this->actingAs($this->applicant)->get(route('tpc.certificate.letter', $this->application))->assertOk();
        $this->assertNull($this->application->certificate->fresh()->printed_at);

        $this->actingAs($this->applicant)->get($card)->assertOk();
        $this->actingAs($this->applicant)->get($card)->assertOk();

        $this->assertSame(1, $this->application->events()->where('step', '08')->count());
    }

    public function test_the_receipt_of_another_application_is_not_found(): void
    {
        $other = TpcCertificateApplication::factory()->for($this->hospital)->withStatus('menunggu_bayaran_proses')->create();
        $payment = PaymentLedger::open($other, 'TPC-PROSES');

        $this->actingAs($this->applicant)->get(route('tpc.certificate.payment', [$this->application, $payment]))->assertNotFound();
        $this->actingAs($this->applicant)->get(route('tpc.certificate.payment', [$other, $payment]))->assertOk();
    }

    public function test_attachment_keeps_its_own_name_and_unknown_ones_are_not_found(): void
    {
        $this->actingAs($this->applicant);

        $this->get(route('tpc.certificate.attachment', [$this->application, 'pasport', 0]))->assertDownload('Fail pasport.pdf');
        $this->get(route('tpc.certificate.attachment', [$this->application, 'pasport', 1]))->assertNotFound();
        $this->get(route('tpc.certificate.attachment', [$this->application, 'lain', 0]))->assertNotFound();
    }

    /**
     * @return array<string, string>
     */
    private function urls(): array
    {
        return [
            'lampiran' => route('tpc.certificate.attachment', [$this->application, 'pasport', 0]),
            'semakan' => route('tpc.certificate.attachment', [$this->application, 'vor', 0]),
            'kad' => route('tpc.certificate.card', $this->application),
            'surat' => route('tpc.certificate.letter', $this->application),
            'resit' => route('tpc.certificate.payment', [$this->application, $this->payment]),
        ];
    }
}
