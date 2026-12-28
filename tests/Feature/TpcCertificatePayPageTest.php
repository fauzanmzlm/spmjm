<?php

namespace Tests\Feature;

use App\Filament\Resources\TpcCertificateApplications\Pages\PayTpcCertificateApplication;
use App\Filament\Resources\TpcCertificateApplications\TpcCertificateApplicationResource;
use App\Models\Facility;
use App\Models\Payment;
use App\Models\TpcCertificateApplication;
use App\Models\TpcQuota;
use App\Models\User;
use App\Support\Tpc\CertificateWorkflow;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class TpcCertificatePayPageTest extends TestCase
{
    use RefreshDatabase;

    private User $applicant;

    private TpcCertificateApplication $application;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-01-04 09:00:00');
        config(['spmjm.tpc.payment_simulation' => true]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $hospital = Facility::factory()->privateHospital()->create(['name' => 'Hospital Seri Damai']);
        TpcQuota::factory()->for($hospital)->create();
        $this->applicant = User::factory()->facilityUser($hospital)->create();
        $this->application = TpcCertificateApplication::factory()->for($hospital)->ready()->create();
        CertificateWorkflow::submit($this->applicant, $this->application);
    }

    public function test_page_is_clearly_a_simulation_and_shows_the_bill(): void
    {
        $this->actingAs($this->applicant)
            ->get($this->url())
            ->assertOk()
            ->assertSee('SIMULASI iGFMAS')
            ->assertSee('Tiada wang sebenar dipotong')
            ->assertSee($this->bill()->bill_no)
            ->assertSee('RM50.00')
            ->assertSee('Hospital Seri Damai')
            ->assertSee('Bayaran berjaya')
            ->assertSee('Bayaran gagal');
    }

    public function test_successful_payment_leads_back_to_the_application(): void
    {
        $this->pay()
            ->callAction('berjaya')
            ->assertNotified('Bayaran RM50.00 diterima')
            ->assertRedirect(TpcCertificateApplicationResource::getUrl('view', ['record' => $this->application]));

        $this->assertSame('menunggu_semakan', $this->application->fresh()->status);
        $this->assertTrue($this->bill()->isPaid());
    }

    public function test_failed_payment_can_be_tried_again(): void
    {
        $page = $this->pay()->callAction('gagal')->assertNotified('Bayaran tidak berjaya')->assertNoRedirect();

        $this->assertSame(['menunggu_bayaran_proses', 1], [$this->application->fresh()->status, $this->bill()->failed_attempts]);

        $page->callAction('berjaya');
        $this->assertSame('menunggu_semakan', $this->application->fresh()->status);
    }

    public function test_page_does_not_exist_while_the_simulation_is_off(): void
    {
        $openTab = $this->pay();
        config(['spmjm.tpc.payment_simulation' => false]);

        $this->actingAs($this->applicant)->get($this->url())->assertNotFound();
        $openTab->call('mountAction', 'berjaya')->assertNotFound();
        $this->assertFalse($this->bill()->isPaid());
    }

    public function test_page_is_closed_to_others(): void
    {
        $stranger = User::factory()->facilityUser(Facility::factory()->privateHospital()->create())->create();
        CertificateWorkflow::confirmPayment($this->applicant, $this->application, 'TPC-PROSES', 'simulasi');

        $this->actingAs($stranger)->get($this->url())->assertNotFound();
        $this->actingAs(User::factory()->unitTpc()->create())->get($this->url())->assertForbidden();
    }

    public function test_page_without_an_unpaid_bill_leads_to_the_application(): void
    {
        $openTab = $this->pay();
        CertificateWorkflow::confirmPayment($this->applicant, $this->application, 'TPC-PROSES', 'simulasi');
        $receipt = $this->bill()->receipt_no;

        $this->actingAs($this->applicant)
            ->get($this->url())
            ->assertRedirect(TpcCertificateApplicationResource::getUrl('view', ['record' => $this->application]));

        // A page left open on the first bill must not pay anything again.
        $openTab->callAction('berjaya')->assertNotNotified('Bayaran RM50.00 diterima')->assertRedirect();
        $this->assertSame([$receipt, 1], [$this->bill()->receipt_no, Payment::query()->count()]);
    }

    private function bill(): Payment
    {
        return Payment::query()->where('code', 'TPC-PROSES')->sole();
    }

    private function url(): string
    {
        return TpcCertificateApplicationResource::getUrl('bayar', ['record' => $this->application]);
    }

    private function pay(): Testable
    {
        return Livewire::actingAs($this->applicant)->test(PayTpcCertificateApplication::class, ['record' => $this->application->id]);
    }
}
