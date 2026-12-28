<?php

namespace App\Support;

use App\Models\Payment;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Bills and receipts of every fee. Until iGFMAS is connected, payments are only simulated. What a payment sets in
 * motion is up to the workflow that opened the bill.
 */
class PaymentLedger
{
    /**
     * Fixed fees: code to description and amount in sen. Fees that depend on the application are worked out by its workflow.
     *
     * @var array<string, array{0: string, 1: int}>
     */
    public const FEES = [
        'TPC-PROSES' => ['Yuran pemprosesan permohonan TPC', 5000],
        'TPC-SIJIL' => ['Yuran sijil TPC', 7000],
    ];

    /**
     * Payments can only be simulated for demonstrations, never on the production server.
     */
    public static function simulationEnabled(): bool
    {
        return config('spmjm.tpc.payment_simulation') === true && ! app()->isProduction();
    }

    /**
     * The bill of this fee, opened the first time it is asked for. Bill and receipt numbers come from the record's own
     * number, so they are never shared. A description and an amount are needed for any code without a fixed fee; an
     * opened bill never changes.
     */
    public static function open(Payable&Model $payable, string $code, ?string $description = null, ?int $amountSen = null): Payment
    {
        $payment = $payable->payments()->firstOrCreate(['code' => $code], [
            'description' => $description ?? self::FEES[$code][0],
            'amount_sen' => $amountSen ?? self::FEES[$code][1],
        ]);

        if ($payment->bill_no === null) {
            $payment->update(['bill_no' => self::number('BIL', $payment)]);
        }

        return $payment;
    }

    /**
     * Mark the bill as paid. Only the call that did so gets true, so a second click changes nothing.
     */
    public static function settle(Payment $payment, User $payer, string $channel): bool
    {
        return self::changeUnpaid($payment, fn (Payment $current): bool => $current->update([
            'receipt_no' => self::number('RST', $current),
            'channel' => $channel,
            'paid_at' => now(),
            'paid_by' => $payer->id,
        ]));
    }

    public static function fail(Payment $payment): void
    {
        self::changeUnpaid($payment, fn (Payment $current): bool => $current->update([
            'failed_attempts' => $current->failed_attempts + 1,
            'last_failed_at' => now(),
        ]));
    }

    /**
     * The bill, or the receipt once it is paid, as a PDF.
     */
    public static function document(Payment $payment): string
    {
        return Pdf::loadView('reports.payment', self::documentData($payment))->setPaper('a4')->output();
    }

    /**
     * @return array{payment: Payment, details: array<string, string>}
     */
    public static function documentData(Payment $payment): array
    {
        return ['payment' => $payment, 'details' => $payment->payable->billDetails()];
    }

    /**
     * The bills and receipts of a record as they are listed on its page.
     *
     * @param  string  $route  name of the route that serves the bill or receipt
     * @return list<array{description: string, number: string, amount: string, status: string, isPaid: bool, isSimulated: bool, linkLabel: string, url: string}>
     */
    public static function rows(Payable&Model $payable, string $route): array
    {
        return $payable->payments()->orderBy('id')->get()->map(fn (Payment $payment): array => [
            'description' => $payment->description,
            'number' => $payment->receipt_no ?? $payment->bill_no,
            'amount' => $payment->amountLabel(),
            'status' => match (true) {
                $payment->isPaid() => "Dibayar {$payment->paid_at->format('d/m/Y')}",
                $payment->failed_attempts > 0 => "Belum dibayar · {$payment->failed_attempts} percubaan gagal",
                default => 'Belum dibayar',
            },
            'isPaid' => $payment->isPaid(),
            'isSimulated' => $payment->isSimulated(),
            'linkLabel' => $payment->isPaid() ? 'Lihat resit' : 'Lihat bil',
            'url' => route($route, [$payable, $payment]),
        ])->all();
    }

    /**
     * @param  callable(Payment): bool  $change
     */
    private static function changeUnpaid(Payment $payment, callable $change): bool
    {
        [$current, $isChanged] = DB::transaction(function () use ($payment, $change): array {
            $current = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());

            return [$current, ! $current->isPaid() && $change($current)];
        });

        $payment->setRawAttributes($current->getAttributes(), sync: true);

        return $isChanged;
    }

    private static function number(string $prefix, Payment $payment): string
    {
        return "{$prefix}-".now()->year.'-'.str_pad((string) $payment->id, 4, '0', STR_PAD_LEFT);
    }
}
