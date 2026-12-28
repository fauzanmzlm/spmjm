<?php

namespace App\Filament\Resources\TpcCertificateApplications\Pages;

use App\Filament\Resources\TpcCertificateApplications\TpcCertificateApplicationResource;
use App\Filament\Resources\TpcQuotaApplications\Pages\Concerns\RunsWorkflowSteps;
use App\Models\TpcCertificateApplication;
use App\Support\AuditLogger;
use App\Support\Labels;
use App\Support\PaymentLedger;
use App\Support\Tpc\AttachmentField;
use App\Support\Tpc\CertificateAccess;
use App\Support\Tpc\CertificateEligibility;
use App\Support\Tpc\CertificateFormCatalog;
use App\Support\Tpc\CertificatePeriod;
use App\Support\Tpc\CertificatePresenter;
use App\Support\Tpc\CertificateSubmission;
use App\Support\Tpc\CertificateWorkflow;
use App\Support\Tpc\ReasonField;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * @property TpcCertificateApplication $record
 */
class ViewTpcCertificateApplication extends ViewRecord
{
    use RunsWorkflowSteps;

    protected static string $resource = TpcCertificateApplicationResource::class;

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
        return TpcCertificateApplication::TYPES[$this->record->type]." · {$this->record->facility->name}";
    }

    public function getBreadcrumbs(): array
    {
        return [
            TpcCertificateApplicationResource::listUrl($this->record->type) => TpcCertificateApplication::TYPES[$this->record->type],
            'Butiran permohonan',
        ];
    }

    public function content(Schema $schema): Schema
    {
        $presenter = new CertificatePresenter($this->record, auth()->user());

        return $schema->components([
            View::make('filament.tpc.certificate-application')->viewData(['presenter' => $presenter]),
            Tabs::make()
                ->contained(false)
                // Five tabs do not fit on a phone; the rest go into a menu instead of off the edge.
                ->scrollable(false)
                ->persistTabInQueryString('tab')
                ->tabs([
                    Tab::make('Maklumat borang')->id('borang')->icon(Heroicon::OutlinedDocumentText)
                        ->schema([View::make('filament.tpc.certificate-form')->viewData(['presenter' => $presenter])]),
                    Tab::make($presenter->attachmentsLabel())->id('lampiran')->icon(Heroicon::OutlinedPaperClip)
                        ->schema([View::make('filament.tpc.certificate-attachments')->viewData(['attachments' => $presenter->attachments()])]),
                    Tab::make('Semakan')->id('semakan')->icon(Heroicon::OutlinedClipboardDocumentCheck)
                        ->visible($presenter->hasReview())
                        ->schema([View::make('filament.tpc.certificate-review')->viewData(['presenter' => $presenter])]),
                    Tab::make('Bayaran')->id('bayaran')->icon(Heroicon::OutlinedCreditCard)
                        ->schema([View::make('filament.tpc.certificate-payments')->viewData(['presenter' => $presenter])]),
                    Tab::make('Sejarah')->id('sejarah')->icon(Heroicon::OutlinedClock)
                        ->schema([View::make('filament.tpc.quota-history')->viewData(['presenter' => $presenter])]),
                ]),
        ]);
    }

    /**
     * The record holds the TPC unit's review, so none of it is sent to the browser as form data.
     */
    protected function fillForm(): void {}

    protected function getHeaderActions(): array
    {
        return [
            ...$this->facilityActions(),
            ...$this->documentActions(),
            $this->reviewAction(),
            $this->closeAction(),
            $this->returnAction(),
            $this->completeAction(),
            $this->generateAction(),
            $this->sendBackAction(),
            $this->rejectAction(),
            $this->approveAction(),
        ];
    }

    /**
     * @return list<Action>
     */
    private function facilityActions(): array
    {
        return [
            Action::make('padam')
                ->label('Padam')
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->outlined()
                ->visible(fn (): bool => CertificateWorkflow::canDelete(auth()->user(), $this->record))
                ->requiresConfirmation()
                ->modalHeading('Padam permohonan ini?')
                ->modalDescription('Semua isian, lampiran dan bil yang belum dibayar akan dipadam dan tidak boleh dipulihkan.')
                ->modalSubmitActionLabel('Padam')
                ->action(function (): void {
                    $type = $this->record->type;
                    CertificateWorkflow::deleteDraft(auth()->user(), $this->record);

                    $this->redirect(TpcCertificateApplicationResource::listUrl($type));
                }),
            Action::make('ubahBorang')
                ->label('Ubah borang')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('gray')
                ->visible(fn (): bool => CertificateWorkflow::canReopen(auth()->user(), $this->record))
                ->requiresConfirmation()
                ->modalHeading('Ubah borang sebelum bayaran?')
                ->modalDescription('Borang perlu dihantar semula selepas diubah. No. rujukan dan bil kekal sama.')
                ->modalSubmitActionLabel('Ubah borang')
                ->action(function (): void {
                    CertificateWorkflow::reopen(auth()->user(), $this->record);

                    $this->redirect(TpcCertificateApplicationResource::getUrl('edit', ['record' => $this->record]));
                }),
            Action::make('kemaskiniBorang')
                ->label('Kemas kini borang')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('primary')
                ->visible(fn (): bool => CertificateWorkflow::canEdit(auth()->user(), $this->record))
                ->url(fn (): string => TpcCertificateApplicationResource::getUrl('edit', ['record' => $this->record])),
            Action::make('bayar')
                ->label(fn (): string => 'Bayar '.CertificateWorkflow::duePayment($this->record)?->amountLabel())
                ->icon(Heroicon::OutlinedCreditCard)
                ->color('primary')
                ->visible(fn (): bool => PaymentLedger::simulationEnabled() && CertificateWorkflow::canPay(auth()->user(), $this->record))
                ->url(fn (): string => TpcCertificateApplicationResource::getUrl('bayar', ['record' => $this->record])),
        ];
    }

    /**
     * @return list<Action>
     */
    private function documentActions(): array
    {
        $isDraft = fn (): bool => $this->record->certificate === null;
        $canOpen = fn (): bool => CertificateAccess::canOpenDocuments(auth()->user(), $this->record);
        $isFacility = fn (): bool => auth()->user()->isRole('fasiliti');

        return [
            Action::make('lihatSurat')
                ->label(fn (): string => $isDraft() ? 'Draf surat' : 'Lihat surat')
                ->icon(Heroicon::OutlinedDocumentText)
                ->color('gray')
                ->visible($canOpen)
                ->url(fn (): string => route('tpc.certificate.letter', $this->record), shouldOpenInNewTab: true),
            Action::make('lihatKad')
                ->label(fn (): string => $isDraft() ? 'Draf kad' : 'Lihat kad')
                ->icon(Heroicon::OutlinedIdentification)
                ->color('gray')
                ->visible(fn (): bool => $canOpen() && ! $isFacility())
                ->url(fn (): string => route('tpc.certificate.card', $this->record), shouldOpenInNewTab: true),
            Action::make('cetakKad')
                ->label('Cetak kad')
                ->icon(Heroicon::OutlinedPrinter)
                ->color('primary')
                ->visible(fn (): bool => $canOpen() && $isFacility())
                ->url(fn (): string => route('tpc.certificate.card', $this->record), shouldOpenInNewTab: true),
        ];
    }

    private function reviewAction(): Action
    {
        return Action::make('rekodSemakan')
            ->label('Rekod semakan')
            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
            ->color('gray')
            ->visible(fn (): bool => CertificateWorkflow::canReview(auth()->user(), $this->record))
            ->modalHeading(fn (): string => $this->record->isElective() ? 'Pengesahan dari negara asal' : 'Pengesahan dari negara asal dan peperiksaan')
            ->modalDescription('Rekod apa yang sudah diterima. Selebihnya boleh ditambah kemudian.')
            ->modalSubmitActionLabel('Simpan')
            ->modalWidth(Width::FourExtraLarge)
            ->fillForm(fn (): array => $this->record->only(['review_data', 'review_attachments', 'review_attachment_names']))
            ->schema(fn (): array => [...$this->homeBoardFields(), ...($this->record->isElective() ? [] : $this->examinationFields())])
            ->action(fn (array $data) => $this->change(
                fn () => CertificateWorkflow::saveReview(auth()->user(), $this->record, $data),
                'Semakan direkod',
            ));
    }

    /**
     * @return list<Field>
     */
    private function homeBoardFields(): array
    {
        $fields = [];

        foreach (CertificateFormCatalog::reviewAttachmentsFor($this->record->type) as $kind => $label) {
            $fields[] = $this->reviewDate("{$kind}_received_on");
            $fields[] = AttachmentField::make("review_attachments.{$kind}", $this->record->reviewDirectory())
                ->label("Salinan {$label}")
                ->multiple()
                ->storeFileNamesIn("review_attachment_names.{$kind}")
                ->preventFilePathTampering();
        }

        return $fields;
    }

    /**
     * @return list<Field>
     */
    private function examinationFields(): array
    {
        return [
            Select::make('review_data.exam_outcome')
                ->label(CertificateFormCatalog::REVIEW_FIELDS['exam_outcome'])
                ->options(CertificateFormCatalog::EXAM_OUTCOMES)
                ->live(),
            $this->reviewDate('exam_passed_on')->visible(fn (Get $get): bool => $get('review_data.exam_outcome') === 'lulus'),
            Textarea::make('review_data.exam_exemption_reason')
                ->label(Labels::titleCase(CertificateFormCatalog::REVIEW_FIELDS['exam_exemption_reason']))
                ->helperText('Fasiliti tidak melihat sebab ini.')
                ->rows(3)
                ->maxLength(1000)
                ->visible(fn (Get $get): bool => $get('review_data.exam_outcome') === 'dikecualikan'),
        ];
    }

    private function reviewDate(string $field): DatePicker
    {
        return DatePicker::make("review_data.{$field}")
            ->label(Labels::titleCase(CertificateFormCatalog::REVIEW_FIELDS[$field]))
            ->maxDate(today())
            ->validationMessages(['before_or_equal' => 'Tarikh tidak boleh pada masa hadapan.']);
    }

    private function closeAction(): Action
    {
        return Action::make('tutup')
            ->label('Tutup permohonan')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->outlined()
            ->visible(fn (): bool => CertificateWorkflow::canClose(auth()->user(), $this->record))
            ->modalHeading('Tutup permohonan ini?')
            ->modalDescription('Untuk permohonan yang tidak akan diteruskan. Tempat kuota yang diambil dilepaskan dan permohonan tidak boleh dibuka semula.')
            ->modalSubmitActionLabel('Tutup permohonan')
            ->schema([ReasonField::make('Alasan', 'Fasiliti akan membaca alasan ini.')])
            ->action(fn (array $data) => $this->change(
                fn () => CertificateWorkflow::close(auth()->user(), $this->record, $data['reason']),
                'Permohonan ditutup',
            ));
    }

    private function returnAction(): Action
    {
        return Action::make('pulangkan')
            ->label('Tidak lengkap')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('warning')
            ->outlined()
            ->visible(fn (): bool => CertificateWorkflow::canReturnIncomplete(auth()->user(), $this->record))
            ->modalHeading('Pulangkan permohonan kepada fasiliti?')
            ->modalDescription('Fasiliti tidak perlu membayar semula selepas pembetulan.')
            ->modalSubmitActionLabel('Pulangkan')
            ->schema([ReasonField::make('Apa yang perlu dilengkapkan', 'Fasiliti akan membaca alasan ini.')])
            ->action(fn (array $data) => $this->change(
                fn () => CertificateWorkflow::returnIncomplete(auth()->user(), $this->record, $data['reason']),
                'Permohonan dipulangkan kepada fasiliti',
            ));
    }

    private function completeAction(): Action
    {
        return Action::make('lengkap')
            ->label('Lengkap')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('primary')
            ->visible(fn (): bool => CertificateWorkflow::canComplete(auth()->user(), $this->record))
            ->requiresConfirmation()
            ->modalHeading('Permohonan ini lengkap?')
            ->modalDescription('Pastikan borang, lampiran dan pengesahan sudah disemak.')
            ->modalSubmitActionLabel('Lengkap')
            ->action(function (): void {
                $gaps = $this->record->needsReview() ? CertificateSubmission::reviewGaps($this->record) : [];

                if ($gaps !== []) {
                    Notification::make()
                        ->title('Rekod semakan belum lengkap')
                        ->body('Rekodkan dahulu: '.implode(', ', $gaps).'.')
                        ->danger()
                        ->persistent()
                        ->send();

                    return;
                }

                $this->change(
                    fn () => CertificateWorkflow::complete(auth()->user(), $this->record),
                    fn (): string => 'Permohonan lengkap. '.(($bill = CertificateWorkflow::duePayment($this->record))
                        ? "Fasiliti diminta membayar {$bill->amountLabel()}"
                        : 'Sijil boleh dijana'),
                );
            });
    }

    private function generateAction(): Action
    {
        return Action::make('janaSijil')
            ->label('Jana sijil')
            ->icon(Heroicon::OutlinedDocumentCheck)
            ->color('primary')
            ->visible(fn (): bool => CertificateWorkflow::canGenerate(auth()->user(), $this->record))
            ->requiresConfirmation()
            ->modalHeading('Hantar sijil kepada Pendaftar untuk disahkan?')
            ->modalDescription('Semak draf kad dan surat dahulu. Kad mencetak nama, no. pasport dan gambar daripada borang ini.')
            ->modalSubmitActionLabel('Jana dan hantar')
            ->action(fn () => $this->change(
                fn () => CertificateWorkflow::generate(auth()->user(), $this->record),
                'Sijil dijana dan dihantar kepada Pendaftar',
            ));
    }

    private function sendBackAction(): Action
    {
        return Action::make('kembalikan')
            ->label('Kembalikan')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->visible(fn (): bool => CertificateWorkflow::canSendBack(auth()->user(), $this->record))
            ->modalHeading('Kembalikan sijil kepada Unit TPC?')
            ->modalDescription('Gunakan ini jika maklumat perlu dibetulkan. Permohonan tidak ditolak.')
            ->modalSubmitActionLabel('Kembalikan')
            ->schema([ReasonField::make('Catatan pembetulan', 'Hanya KKM yang membaca catatan ini.')])
            ->action(fn (array $data) => $this->change(
                fn () => CertificateWorkflow::sendBack(auth()->user(), $this->record, $data['reason']),
                'Sijil dikembalikan kepada Unit TPC',
            ));
    }

    private function rejectAction(): Action
    {
        return Action::make('tidakSahkan')
            ->label('Tidak sahkan')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->outlined()
            ->visible(fn (): bool => CertificateWorkflow::canReject(auth()->user(), $this->record))
            ->modalHeading('Tolak sijil ini?')
            ->modalDescription('Permohonan ditamatkan. Fasiliti boleh memohon semula dengan permohonan dan bayaran baharu.')
            ->modalSubmitActionLabel('Tidak sahkan')
            ->schema([ReasonField::make('Alasan', 'Fasiliti akan membaca alasan ini.')])
            ->action(fn (array $data) => $this->change(
                fn () => CertificateWorkflow::reject(auth()->user(), $this->record, $data['reason']),
                'Sijil TPC tidak disahkan',
            ));
    }

    private function approveAction(): Action
    {
        return Action::make('sahkan')
            ->label('Sahkan')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (): bool => CertificateWorkflow::canApprove(auth()->user(), $this->record))
            ->requiresConfirmation()
            ->modalHeading(fn (): string => "Sahkan sijil TPC untuk {$this->record->nurse_name}?")
            ->modalDescription(fn (): string => $this->certificateNote())
            ->modalSubmitActionLabel('Sahkan')
            ->action(fn () => $this->change(
                fn () => CertificateWorkflow::approve(auth()->user(), $this->record),
                'Sijil TPC disahkan',
            ));
    }

    /**
     * What the registrar is about to put their name to.
     */
    private function certificateNote(): string
    {
        $placementBlock = CertificateEligibility::placementBlock($this->record);

        if ($placementBlock !== null) {
            return $placementBlock;
        }

        [$startsOn, $expiresOn] = CertificatePeriod::for($this->record, now());
        $number = $this->record->knownTpcNo();

        return "Tempat amalan: {$this->record->placeOfPractice()}. Sah {$startsOn->format('d/m/Y')} hingga {$expiresOn->format('d/m/Y')}. "
            .($number ? "Nombor TPC kekal {$number}." : 'Nombor TPC baharu akan diberikan.');
    }
}
