<?php

namespace App\Filament\Resources\RegistrationApplications\Pages;

use App\Filament\Concerns\RunsWorkflowSteps;
use App\Filament\Resources\RegistrationApplications\RegistrationApplicationResource;
use App\Models\Payment;
use App\Models\RegistrationApplication;
use App\Support\PaymentLedger;
use App\Support\Registration\RegistrationAccess;
use App\Support\Registration\RegistrationPresenter;
use App\Support\Registration\RegistrationWorkflow;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

/**
 * Stands in for iGFMAS in demonstrations. It does not exist where payments are not simulated.
 *
 * @property RegistrationApplication $record
 */
class PayRegistrationApplication extends Page
{
    use InteractsWithRecord;
    use RunsWorkflowSteps;

    protected static string $resource = RegistrationApplicationResource::class;

    protected string $view = 'filament.tpc.payment-simulation';

    public function mount(int|string $record): void
    {
        abort_unless(PaymentLedger::simulationEnabled(), 404);

        $this->record = $this->resolveRecord($record);

        abort_unless(RegistrationAccess::isApplicant(auth()->user(), $this->record), 403);

        if (! RegistrationWorkflow::canPay(auth()->user(), $this->record)) {
            $this->redirect(RegistrationApplicationResource::getUrl('view', ['record' => $this->record]));
        }
    }

    public function getTitle(): string|Htmlable
    {
        return $this->record->kind === 'NA' ? 'Bayaran APC' : 'Bayaran RON';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->record->reference_no;
    }

    public function getBreadcrumbs(): array
    {
        return [
            RegistrationApplicationResource::listUrl($this->record->kind) => RegistrationApplication::KINDS[$this->record->kind],
            RegistrationApplicationResource::getUrl('view', ['record' => $this->record]) => $this->record->reference_no,
            'Bayaran',
        ];
    }

    /**
     * @return array{payment: Payment, details: array<string, string>, warning: string}
     */
    protected function getViewData(): array
    {
        $payment = $this->bill();

        return [
            'payment' => $payment,
            'details' => ['Bil' => $payment->bill_no, 'Bayaran' => $payment->description, ...$this->record->billDetails()],
            'warning' => RegistrationPresenter::NO_REFUND,
        ];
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
                    fn () => RegistrationWorkflow::confirmPayment(auth()->user(), $this->record, Payment::CHANNEL_SIMULATION),
                    fn (): string => "Bayaran {$this->bill()->amountLabel()} diterima",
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
                    RegistrationWorkflow::failPayment(auth()->user(), $this->record);
                    Notification::make()->title('Bayaran tidak berjaya')->body('Tiada bayaran direkod. Cuba semula.')->danger()->send();
                } catch (ValidationException $exception) {
                    // Paid in another tab, so there is nothing left to do on this page.
                    $this->change(fn () => throw $exception, '');
                }
            });
    }

    /**
     * An application has one bill, which stays on the page after it is paid.
     */
    private function bill(): Payment
    {
        return $this->record->payments()->latest('id')->firstOrNew();
    }
}
