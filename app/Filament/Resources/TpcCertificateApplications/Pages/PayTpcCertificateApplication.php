<?php

namespace App\Filament\Resources\TpcCertificateApplications\Pages;

use App\Filament\Resources\TpcCertificateApplications\TpcCertificateApplicationResource;
use App\Filament\Resources\TpcQuotaApplications\Pages\Concerns\RunsWorkflowSteps;
use App\Models\Payment;
use App\Models\TpcCertificateApplication;
use App\Support\PaymentLedger;
use App\Support\Tpc\CertificateWorkflow;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/**
 * Stands in for iGFMAS in demonstrations. It does not exist where payments are not simulated.
 *
 * @property TpcCertificateApplication $record
 */
class PayTpcCertificateApplication extends Page
{
    use InteractsWithRecord;
    use RunsWorkflowSteps;

    protected static string $resource = TpcCertificateApplicationResource::class;

    protected string $view = 'filament.tpc.payment-simulation';

    /**
     * The fee this page was opened for, so it can never pay a later one.
     */
    #[Locked]
    public string $code = '';

    public function mount(int|string $record): void
    {
        abort_unless(PaymentLedger::simulationEnabled(), 404);

        $this->record = $this->resolveRecord($record);

        abort_unless(auth()->user()->isRole('fasiliti'), 403);

        $bill = CertificateWorkflow::duePayment($this->record);

        if ($bill === null) {
            $this->redirect(TpcCertificateApplicationResource::getUrl('view', ['record' => $this->record]));

            return;
        }

        $this->code = $bill->code;
    }

    public function getTitle(): string|Htmlable
    {
        return 'Bayaran TPC';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->record->reference_no;
    }

    public function getBreadcrumbs(): array
    {
        return [
            TpcCertificateApplicationResource::listUrl($this->record->type) => TpcCertificateApplication::TYPES[$this->record->type],
            TpcCertificateApplicationResource::getUrl('view', ['record' => $this->record]) => $this->record->reference_no,
            'Bayaran',
        ];
    }

    /**
     * @return array{payment: Payment, details: array<string, string>}
     */
    protected function getViewData(): array
    {
        $payment = $this->record->payments()->where('code', $this->code)->firstOrNew();

        return ['payment' => $payment, 'details' => ['Bil' => $payment->bill_no, 'Bayaran' => $payment->description, ...$this->record->billDetails()]];
    }

    public function berjayaAction(): Action
    {
        return Action::make('berjaya')
            ->label('Bayaran berjaya')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->action(function (): void {
                abort_unless(PaymentLedger::simulationEnabled(), 404);

                $this->change(
                    fn () => CertificateWorkflow::confirmPayment(auth()->user(), $this->record, $this->code, Payment::CHANNEL_SIMULATION),
                    fn (): string => "Bayaran {$this->record->payments()->where('code', $this->code)->sole()->amountLabel()} diterima",
                );
            });
    }

    public function gagalAction(): Action
    {
        return Action::make('gagal')
            ->label('Bayaran gagal')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->outlined()
            ->action(function (): void {
                abort_unless(PaymentLedger::simulationEnabled(), 404);

                try {
                    CertificateWorkflow::failPayment(auth()->user(), $this->record, $this->code);
                    Notification::make()->title('Bayaran tidak berjaya')->body('Tiada bayaran direkod. Cuba semula.')->danger()->send();
                } catch (ValidationException $exception) {
                    // Paid in another tab, so there is nothing left to do on this page.
                    $this->change(fn () => throw $exception, '');
                }
            });
    }
}
