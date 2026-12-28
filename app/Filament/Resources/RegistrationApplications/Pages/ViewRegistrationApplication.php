<?php

namespace App\Filament\Resources\RegistrationApplications\Pages;

use App\Filament\Concerns\RunsWorkflowSteps;
use App\Filament\Resources\RegistrationApplications\RegistrationApplicationResource;
use App\Models\RegistrationApplication;
use App\Support\AuditLogger;
use App\Support\PaymentLedger;
use App\Support\Registration\ApplicationKind;
use App\Support\Registration\RegistrationAccess;
use App\Support\Registration\RegistrationPresenter;
use App\Support\Registration\RegistrationWorkflow;
use App\Support\Workflow\ReasonField;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * @property RegistrationApplication $record
 */
class ViewRegistrationApplication extends ViewRecord
{
    use RunsWorkflowSteps;

    protected static string $resource = RegistrationApplicationResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        AuditLogger::log('view', $this->record);
    }

    public function getTitle(): string|Htmlable
    {
        return $this->record->reference_no ?? 'Draf permohonan';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return RegistrationApplication::KINDS[$this->record->kind]." · {$this->record->nurse_name}";
    }

    public function getBreadcrumbs(): array
    {
        return [
            RegistrationApplicationResource::listUrl($this->record->kind) => RegistrationApplication::KINDS[$this->record->kind],
            'Butiran permohonan',
        ];
    }

    public function content(Schema $schema): Schema
    {
        $presenter = $this->presenter();

        return $schema->components([
            View::make('filament.registration.application')->viewData(['presenter' => $presenter]),
            Tabs::make()
                ->contained(false)
                // Five tabs do not fit on a phone; the rest go into a menu instead of off the edge.
                ->scrollable(false)
                ->persistTabInQueryString('tab')
                ->tabs([
                    Tab::make('Maklumat borang')->id('borang')->icon(Heroicon::OutlinedDocumentText)
                        ->visible($presenter->showsForm())
                        ->schema([View::make('filament.registration.form')->viewData(['presenter' => $presenter])]),
                    Tab::make($presenter->attachmentsLabel())->id('lampiran')->icon(Heroicon::OutlinedPaperClip)
                        ->visible($presenter->showsForm())
                        ->schema([View::make('filament.tpc.certificate-attachments')->viewData(['attachments' => $presenter->attachments()])]),
                    Tab::make('Semakan')->id('semakan')->icon(Heroicon::OutlinedClipboardDocumentCheck)
                        ->schema([View::make('filament.registration.review')->viewData(['presenter' => $presenter])]),
                    Tab::make('Bayaran')->id('bayaran')->icon(Heroicon::OutlinedCreditCard)
                        ->schema([View::make('filament.tpc.certificate-payments')->viewData(['presenter' => $presenter, 'emptyText' => 'Tiada bil setakat ini.'])]),
                    Tab::make('Sejarah')->id('sejarah')->icon(Heroicon::OutlinedClock)
                        ->schema([View::make('filament.tpc.quota-history')->viewData(['presenter' => $presenter])]),
                ]),
        ]);
    }

    /**
     * The page shows each user what they may know, so the record itself is not sent to the browser as form data.
     */
    protected function fillForm(): void {}

    protected function getHeaderActions(): array
    {
        return [
            $this->withdrawAction(),
            $this->editAction(),
            $this->payAction(),
            $this->documentAction(),
            $this->returnAction(),
            $this->rejectAction(),
            $this->confirmAction(),
            $this->approveAction(),
        ];
    }

    private function withdrawAction(): Action
    {
        return Action::make('tarikBalik')
            ->label('Tarik balik')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->outlined()
            ->visible(fn (): bool => RegistrationWorkflow::canWithdraw(auth()->user(), $this->record))
            ->requiresConfirmation()
            ->modalHeading('Tarik balik permohonan ini?')
            ->modalDescription('Permohonan akan ditutup dan tidak boleh dibuka semula. Anda boleh membuat permohonan baharu.')
            ->modalSubmitActionLabel('Tarik balik')
            ->action(fn () => $this->change(
                fn () => RegistrationWorkflow::withdraw(auth()->user(), $this->record),
                'Permohonan ditarik balik',
            ));
    }

    private function editAction(): Action
    {
        return Action::make('kemaskini')
            ->label('Kemas kini borang')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('primary')
            ->visible(fn (): bool => RegistrationWorkflow::canEdit(auth()->user(), $this->record))
            ->url(fn (): string => RegistrationApplicationResource::getUrl('edit', ['record' => $this->record]));
    }

    private function payAction(): Action
    {
        return Action::make('bayar')
            ->label(fn (): string => 'Bayar '.RegistrationWorkflow::duePayment($this->record)?->amountLabel())
            ->icon(Heroicon::OutlinedCreditCard)
            ->color('primary')
            ->visible(fn (): bool => PaymentLedger::simulationEnabled() && RegistrationWorkflow::canPay(auth()->user(), $this->record))
            ->url(fn (): string => RegistrationApplicationResource::getUrl('bayar', ['record' => $this->record]));
    }

    private function documentAction(): Action
    {
        return Action::make('dokumen')
            ->label(fn (): string => ($this->record->license === null ? 'Draf ' : '').($this->record->kind === 'NA' ? 'Sijil APC' : 'Surat RON'))
            ->icon(Heroicon::OutlinedDocumentText)
            ->color('gray')
            ->visible(fn (): bool => RegistrationAccess::canOpenDocument(auth()->user(), $this->record))
            ->url(fn (): string => route('registration.document', $this->record), shouldOpenInNewTab: true);
    }

    /**
     * The reviewer and the registrar both send it back to the applicant, each from their own step.
     */
    private function returnAction(): Action
    {
        $isReviewer = fn (): bool => RegistrationAccess::canReview(auth()->user(), $this->record);

        return Action::make('pulangkan')
            ->label('Pulangkan')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('warning')
            ->outlined()
            ->visible(fn (): bool => $isReviewer() || RegistrationAccess::canDecide(auth()->user(), $this->record))
            ->modalHeading('Pulangkan permohonan kepada pemohon?')
            ->modalDescription(fn (): string => $this->record->isPaid()
                ? 'Permohonan akan disemak semula selepas dibetulkan. Pemohon tidak perlu membayar semula.'
                : 'Permohonan akan disemak semula selepas dibetulkan.')
            ->modalSubmitActionLabel('Pulangkan')
            ->schema([ReasonField::make('Apa yang perlu dibetulkan', 'Pemohon akan membaca alasan ini.')])
            ->action(fn (array $data) => $this->change(
                fn () => $isReviewer()
                    ? RegistrationWorkflow::returnForCorrection(auth()->user(), $this->record, $data['reason'])
                    : RegistrationWorkflow::sendBack(auth()->user(), $this->record, $data['reason']),
                'Permohonan dipulangkan kepada pemohon',
            ));
    }

    private function rejectAction(): Action
    {
        return Action::make('tolak')
            ->label('Tolak')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->outlined()
            ->visible(fn (): bool => RegistrationAccess::canDecide(auth()->user(), $this->record))
            ->modalHeading('Tolak permohonan ini?')
            ->modalDescription(fn (): string => 'Permohonan ditamatkan dan tidak boleh dibuka semula.'
                .($this->record->isPaid() ? ' Bayaran tidak dikembalikan.' : ''))
            ->modalSubmitActionLabel('Tolak')
            ->schema([ReasonField::make('Alasan', 'Pemohon akan membaca alasan ini.')])
            ->action(fn (array $data) => $this->change(
                fn () => RegistrationWorkflow::reject(auth()->user(), $this->record, $data['reason']),
                'Permohonan ditolak',
            ));
    }

    private function confirmAction(): Action
    {
        return Action::make('sahkan')
            ->label('Sahkan')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('primary')
            ->visible(fn (): bool => RegistrationAccess::canReview(auth()->user(), $this->record))
            ->modalHeading(fn (): string => "Sahkan permohonan {$this->record->nurse_name}?")
            ->modalDescription(fn (): ?string => $this->presenter()->cpdNote())
            ->modalSubmitActionLabel('Sahkan')
            ->schema(fn (): array => array_map(
                fn (string $check, string $statement): Checkbox => Checkbox::make("checks.{$check}")
                    ->label($statement)
                    ->accepted()
                    ->validationMessages(['accepted' => 'Tandakan pengesahan ini.']),
                array_keys($statements = ApplicationKind::for($this->record->kind)->reviewChecks($this->record)),
                $statements,
            ))
            ->action(fn (array $data) => $this->change(
                fn () => RegistrationWorkflow::confirm(auth()->user(), $this->record, $data['checks']),
                fn (): string => ($bill = RegistrationWorkflow::duePayment($this->record))
                    ? "Permohonan disahkan. Pemohon diminta membayar {$bill->amountLabel()}"
                    : 'Permohonan disahkan dan dihantar kepada Pendaftar',
            ));
    }

    private function approveAction(): Action
    {
        return Action::make('luluskan')
            ->label('Luluskan')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (): bool => RegistrationAccess::canDecide(auth()->user(), $this->record))
            ->requiresConfirmation()
            ->modalHeading(fn (): string => "Luluskan permohonan {$this->record->nurse_name}?")
            ->modalDescription(fn (): string => $this->presenter()->approvalNote())
            ->modalSubmitActionLabel('Luluskan')
            ->action(fn () => $this->change(
                fn () => RegistrationWorkflow::approve(auth()->user(), $this->record),
                fn (): string => 'Permohonan diluluskan. '
                    .ApplicationKind::for($this->record->kind)->licenseCode()." {$this->record->license()->value('license_no')} dikeluarkan",
            ));
    }

    private function presenter(): RegistrationPresenter
    {
        return new RegistrationPresenter($this->record, auth()->user());
    }
}
