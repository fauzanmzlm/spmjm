<?php

namespace App\Filament\Resources\TpcQuotaApplications\Pages;

use App\Filament\Resources\TpcQuotaApplications\TpcQuotaApplicationResource;
use App\Models\TpcQuotaApplication;
use App\Support\AuditLogger;
use App\Support\Labels;
use App\Support\Tpc\QuotaPresenter;
use App\Support\Tpc\QuotaRatio;
use App\Support\Tpc\QuotaWorkflow;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * @property TpcQuotaApplication $record
 */
class ViewTpcQuotaApplication extends ViewRecord
{
    protected static string $resource = TpcQuotaApplicationResource::class;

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
        return TpcQuotaApplication::TYPES[$this->record->type]." · {$this->record->facility->name}";
    }

    public function getBreadcrumbs(): array
    {
        return [
            TpcQuotaApplicationResource::listUrl($this->record->type) => TpcQuotaApplication::TYPES[$this->record->type],
            'Butiran permohonan',
        ];
    }

    public function content(Schema $schema): Schema
    {
        $presenter = new QuotaPresenter($this->record, auth()->user());

        return $schema->components([
            View::make('filament.tpc.quota-application')->viewData(['presenter' => $presenter]),
            Tabs::make()
                ->contained(false)
                ->persistTabInQueryString('tab')
                ->tabs([
                    Tab::make('Maklumat borang')->id('borang')->icon(Heroicon::OutlinedDocumentText)
                        ->schema([View::make('filament.tpc.quota-form')->viewData(['presenter' => $presenter])]),
                    Tab::make($presenter->attachmentsLabel())->id('lampiran')->icon(Heroicon::OutlinedPaperClip)
                        ->schema([View::make('filament.tpc.quota-attachments')->viewData(['presenter' => $presenter])]),
                    Tab::make('Sejarah')->id('sejarah')->icon(Heroicon::OutlinedClock)
                        ->schema([View::make('filament.tpc.quota-history')->viewData(['presenter' => $presenter])]),
                ]),
        ]);
    }

    /**
     * The record holds the decision before the facility may know it, so none of it is sent to the browser as form data.
     */
    protected function fillForm(): void {}

    protected function getHeaderActions(): array
    {
        return [
            Action::make('kemaskiniBorang')
                ->label('Kemas kini borang')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('primary')
                ->visible(fn (): bool => QuotaWorkflow::canEdit(auth()->user(), $this->record))
                ->url(fn (): string => TpcQuotaApplicationResource::getUrl('edit', ['record' => $this->record])),
            Action::make('lihatSurat')
                ->label('Lihat surat')
                ->icon(Heroicon::OutlinedDocumentText)
                ->color('gray')
                ->visible(fn (): bool => $this->canOpenLetter())
                ->url(fn (): string => route('tpc.quota.letter', $this->record), shouldOpenInNewTab: true),
            $this->returnAction(),
            $this->generateLetterAction(),
            $this->sendBackAction(),
            $this->rejectAction(),
            $this->approveAction(),
            $this->sendLetterAction(),
        ];
    }

    private function returnAction(): Action
    {
        return Action::make('pulangkan')
            ->label('Tidak lengkap')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('warning')
            ->visible(fn (): bool => QuotaWorkflow::canReturnIncomplete(auth()->user(), $this->record))
            ->modalHeading('Pulangkan permohonan kepada fasiliti?')
            ->modalSubmitActionLabel('Pulangkan')
            ->schema([$this->reasonField('Apa yang perlu dilengkapkan', 'Fasiliti akan membaca alasan ini.')])
            ->action(fn (array $data) => $this->change(
                fn () => QuotaWorkflow::returnIncomplete(auth()->user(), $this->record, $data['reason']),
                'Permohonan dipulangkan kepada fasiliti',
            ));
    }

    private function generateLetterAction(): Action
    {
        return Action::make('janaSurat')
            ->label('Jana surat')
            ->icon(Heroicon::OutlinedDocumentCheck)
            ->color('primary')
            ->visible(fn (): bool => QuotaWorkflow::canForward(auth()->user(), $this->record))
            ->modalHeading('Permohonan lengkap: jana surat untuk Pendaftar')
            ->modalDescription(fn (): string => $this->ratioNote())
            ->modalSubmitActionLabel('Jana dan hantar kepada Pendaftar')
            ->fillForm(fn (): array => ['approved_count' => $this->record->approved_count ?? $this->record->requested_count])
            ->schema([
                TextInput::make('approved_count')
                    ->label(Labels::titleCase('Bilangan diluluskan'))
                    ->helperText(fn (): string => "Dipohon: {$this->record->requested_count} orang. Boleh dikurangkan, tetapi tidak boleh melebihi bilangan dipohon.")
                    ->integer()
                    ->minValue(1)
                    ->maxValue(fn (): int => (int) $this->record->requested_count)
                    ->required()
                    ->validationMessages([
                        'required' => 'Nyatakan bilangan diluluskan.',
                        'integer' => 'Isi nombor bulat.',
                        'min' => 'Bilangan minimum ialah :min.',
                        'max' => 'Bilangan tidak boleh melebihi :max.',
                    ]),
            ])
            ->action(fn (array $data) => $this->change(
                fn () => QuotaWorkflow::forward(auth()->user(), $this->record, (int) $data['approved_count']),
                'Surat dijana dan dihantar kepada Pendaftar',
            ));
    }

    private function sendBackAction(): Action
    {
        return Action::make('kembalikanSurat')
            ->label('Kembalikan surat')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->visible(fn (): bool => QuotaWorkflow::canSendBackToUnit(auth()->user(), $this->record))
            ->modalHeading('Kembalikan surat kepada Unit TPC?')
            ->modalDescription('Gunakan ini jika surat atau bilangan perlu dibetulkan. Permohonan tidak ditolak.')
            ->modalSubmitActionLabel('Kembalikan')
            ->schema([$this->reasonField('Catatan pembetulan', 'Hanya Unit TPC yang membaca catatan ini.')])
            ->action(fn (array $data) => $this->change(
                fn () => QuotaWorkflow::sendBackToUnit(auth()->user(), $this->record, $data['reason']),
                'Surat dikembalikan kepada Unit TPC',
            ));
    }

    private function rejectAction(): Action
    {
        return Action::make('tidakLulus')
            ->label('Tidak lulus')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (): bool => QuotaWorkflow::canReject(auth()->user(), $this->record))
            ->modalHeading('Tolak permohonan ini?')
            ->modalDescription('Fasiliti boleh memohon semula selepas menerima surat keputusan.')
            ->modalSubmitActionLabel('Tidak lulus')
            ->schema([$this->reasonField('Alasan', 'Alasan ini dicetak dalam surat kepada fasiliti.')])
            ->action(fn (array $data) => $this->change(
                fn () => QuotaWorkflow::reject(auth()->user(), $this->record, $data['reason']),
                'Permohonan tidak diluluskan',
            ));
    }

    private function approveAction(): Action
    {
        return Action::make('lulus')
            ->label('Lulus')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (): bool => QuotaWorkflow::canApprove(auth()->user(), $this->record))
            ->requiresConfirmation()
            ->modalHeading(fn (): string => "Luluskan {$this->record->approved_count} orang untuk {$this->record->facility->name}?")
            ->modalDescription(fn (): string => $this->ratioNote())
            ->modalSubmitActionLabel('Lulus')
            ->action(fn () => $this->change(
                fn () => QuotaWorkflow::approve(auth()->user(), $this->record),
                'Permohonan diluluskan',
            ));
    }

    private function sendLetterAction(): Action
    {
        return Action::make('hantarSurat')
            ->label('Hantar surat')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('primary')
            ->visible(fn (): bool => QuotaWorkflow::canSendLetter(auth()->user(), $this->record))
            ->requiresConfirmation()
            ->modalHeading('Hantar surat keputusan kepada fasiliti?')
            ->modalDescription(fn (): string => $this->record->isApproved()
                ? 'Kuota akan direkod dan surat ini tidak boleh diubah lagi.'
                : 'Fasiliti akan dimaklumkan bahawa permohonan tidak diluluskan. Surat ini tidak boleh diubah lagi.')
            ->modalSubmitActionLabel('Hantar')
            ->action(fn () => $this->change(
                fn () => QuotaWorkflow::sendLetter(auth()->user(), $this->record),
                'Surat keputusan dihantar kepada fasiliti',
            ));
    }

    private function reasonField(string $label, string $helperText): Textarea
    {
        return Textarea::make('reason')
            ->label(Labels::titleCase($label))
            ->helperText($helperText)
            ->rows(4)
            ->maxLength(2000)
            ->required()
            ->validationMessages(['required' => 'Nyatakan alasan.']);
    }

    private function ratioNote(): string
    {
        $ratio = QuotaRatio::for($this->record, $this->record->approved_count);

        return "Nisbah 60:40: {$ratio->verdict()} ({$ratio->summary()}).";
    }

    private function canOpenLetter(): bool
    {
        $statuses = auth()->user()->isRole('fasiliti')
            ? [TpcQuotaApplication::STATUS_DONE]
            : [TpcQuotaApplication::STATUS_APPROVAL, TpcQuotaApplication::STATUS_DECIDED, TpcQuotaApplication::STATUS_DONE];

        return in_array($this->record->status, $statuses, true);
    }

    /**
     * Run one step of the workflow, then reload so the page and the menu badges show the new state. A refused step,
     * such as one already taken by a colleague, is explained the same way.
     *
     * @param  Closure(): void  $step
     */
    private function change(Closure $step, string $successMessage): void
    {
        try {
            $step();
            Notification::make()->title($successMessage)->success()->send();
        } catch (ValidationException $exception) {
            Notification::make()->title(Arr::first(Arr::flatten($exception->errors())))->danger()->persistent()->send();
        }

        $this->redirect(TpcQuotaApplicationResource::getUrl('view', ['record' => $this->record]));
    }
}
