<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\TpcCertificateApplication;
use App\Models\User;
use App\Support\PaymentLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentLedgerTest extends TestCase
{
    use RefreshDatabase;

    private TpcCertificateApplication $application;

    private User $payer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-28 10:00:00');
        $this->application = TpcCertificateApplication::factory()->withStatus('menunggu_bayaran_proses')->create([
            'reference_no' => 'TPC-NT-2026-0001',
            'nurse_name' => 'Maria Santos',
        ]);
        $this->payer = User::factory()->facilityUser($this->application->facility)->create();
    }

    public function test_opening_a_bill_twice_keeps_one_bill(): void
    {
        $bill = PaymentLedger::open($this->application, 'TPC-PROSES');
        $this->assertTrue(PaymentLedger::open($this->application, 'TPC-PROSES')->is($bill));

        $certificateBill = PaymentLedger::open($this->application, 'TPC-SIJIL');

        $this->assertSame(['BIL-2026-0001', 5000, 'RM50.00', false], [$bill->bill_no, $bill->amount_sen, $bill->amountLabel(), $bill->isPaid()]);
        $this->assertSame(['BIL-2026-0002', 7000, 'RM70.00'], [$certificateBill->bill_no, $certificateBill->amount_sen, $certificateBill->amountLabel()]);
        $this->assertSame(2, $this->application->payments()->count());
    }

    public function test_a_workflow_may_set_the_amount_of_a_new_bill(): void
    {
        $bill = PaymentLedger::open($this->application, 'RON', 'Yuran RON 3 tahun', 7500);
        $again = PaymentLedger::open($this->application, 'RON', 'Yuran RON 1 tahun', 2500);

        $this->assertTrue($again->is($bill));
        $this->assertSame(['Yuran RON 3 tahun', 'RM75.00'], [$again->description, $again->amountLabel()]);
    }

    public function test_settling_twice_gives_one_receipt(): void
    {
        $bill = PaymentLedger::open($this->application, 'TPC-PROSES');
        $openedEarlier = Payment::query()->find($bill->id);

        $this->assertTrue(PaymentLedger::settle($bill, $this->payer, 'simulasi'));
        $this->travel(5)->minutes();
        $this->assertFalse(PaymentLedger::settle($openedEarlier, $this->payer, 'simulasi'));

        $bill->refresh();
        $this->assertSame('RST-2026-0001', $bill->receipt_no);
        $this->assertSame('2026-12-28 10:00:00', $bill->paid_at->toDateTimeString());
        $this->assertSame([$this->payer->id, 'simulasi'], [$bill->paid_by, $bill->channel]);
    }

    public function test_a_failed_payment_can_be_retried_and_never_undoes_a_paid_one(): void
    {
        $bill = PaymentLedger::open($this->application, 'TPC-PROSES');

        PaymentLedger::fail($bill);
        $this->assertSame([1, false], [$bill->fresh()->failed_attempts, $bill->fresh()->isPaid()]);

        PaymentLedger::settle($bill, $this->payer, 'simulasi');
        PaymentLedger::fail($bill);

        $this->assertSame([1, 'RST-2026-0001'], [$bill->fresh()->failed_attempts, $bill->fresh()->receipt_no]);
    }

    public function test_bill_and_simulated_receipt_say_what_they_are(): void
    {
        $bill = PaymentLedger::open($this->application, 'TPC-PROSES');

        $this->assertStringContainsString('BIL PROFORMA', $this->html($bill));
        $this->assertStringNotContainsString('SIMULASI', $this->html($bill));
        $this->assertStringStartsWith('%PDF', PaymentLedger::document($bill));

        PaymentLedger::settle($bill, $this->payer, 'simulasi');

        foreach (['RESIT', 'RST-2026-0001', 'RM50.00', 'TPC-NT-2026-0001', 'Maria Santos', 'SIMULASI, BUKAN RESIT RASMI'] as $text) {
            $this->assertStringContainsString($text, $this->html($bill));
        }
    }

    public function test_simulation_is_never_enabled_in_production(): void
    {
        config(['spmjm.tpc.payment_simulation' => false]);
        $this->assertFalse(PaymentLedger::simulationEnabled());

        config(['spmjm.tpc.payment_simulation' => true]);
        $this->assertTrue(PaymentLedger::simulationEnabled());

        $this->app->detectEnvironment(fn (): string => 'production');
        $this->assertFalse(PaymentLedger::simulationEnabled());
    }

    private function html(Payment $payment): string
    {
        return view('reports.payment', PaymentLedger::documentData($payment->fresh()))->render();
    }
}
