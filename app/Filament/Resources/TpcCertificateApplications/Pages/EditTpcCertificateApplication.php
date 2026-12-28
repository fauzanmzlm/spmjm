<?php

namespace App\Filament\Resources\TpcCertificateApplications\Pages;

use App\Filament\Resources\TpcCertificateApplications\TpcCertificateApplicationResource;
use App\Filament\Resources\TpcQuotaApplications\Pages\Concerns\ShowsWorkflowErrors;
use App\Models\TpcCertificateApplication;
use App\Support\Tpc\CertificateWorkflow;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * @property TpcCertificateApplication $record
 */
class EditTpcCertificateApplication extends EditRecord
{
    use ShowsWorkflowErrors;

    protected static string $resource = TpcCertificateApplicationResource::class;

    public static bool $formActionsAreSticky = true;

    public function getTitle(): string|Htmlable
    {
        return TpcCertificateApplication::TYPES[$this->record->type];
    }

    public function getSubheading(): string|Htmlable|null
    {
        return implode(' · ', array_filter([
            $this->record->reference_no,
            $this->record->facility->name,
            $this->record->statusLabel(),
        ]));
    }

    public function getBreadcrumbs(): array
    {
        return [
            TpcCertificateApplicationResource::listUrl($this->record->type) => TpcCertificateApplication::TYPES[$this->record->type],
            'Borang permohonan',
        ];
    }

    public function hantarAction(): Action
    {
        return Action::make('hantar')
            ->label('Hantar permohonan')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('primary')
            ->requiresConfirmation()
            ->modalHeading('Hantar permohonan kepada Unit TPC?')
            ->modalDescription(fn (): string => $this->isCorrection()
                ? 'Selepas dihantar, borang hanya boleh diubah jika Unit TPC memulangkannya.'
                : 'Unit TPC akan menyemaknya selepas bayaran proses RM50.00 dibuat. Borang boleh diubah sebelum bayaran itu.')
            ->modalSubmitActionLabel('Hantar')
            ->action(function (): void {
                try {
                    $this->submitApplication();
                } catch (ValidationException $exception) {
                    // The errors are on the form behind the confirmation, so it must not stay open on top of them.
                    $this->unmountAction();

                    throw $exception;
                }
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('padamDraf')
                ->label('Padam draf')
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->outlined()
                ->visible(fn (): bool => CertificateWorkflow::canDelete(auth()->user(), $this->record))
                ->requiresConfirmation()
                ->modalHeading('Padam draf ini?')
                ->modalDescription('Semua isian dan lampiran draf ini akan dipadam dan tidak boleh dipulihkan.')
                ->modalSubmitActionLabel('Padam')
                ->action(function (): void {
                    $type = $this->record->type;
                    CertificateWorkflow::deleteDraft(auth()->user(), $this->record);

                    $this->redirect(TpcCertificateApplicationResource::listUrl($type));
                }),
        ];
    }

    protected function getFormActions(): array
    {
        return [
            $this->hantarAction(),
            $this->getSaveFormAction()->label('Simpan draf')->color('gray'),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Draf disimpan';
    }

    /**
     * Only the fields the facility fills in are sent to the browser, never the TPC unit's review. The photo is kept as
     * a list like every other attachment, but its field holds a single file.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = [
            ...Arr::only($data, CertificateWorkflow::DRAFT_FIELDS),
            'legacy_expires_on' => $this->record->legacy_expires_on?->toDateString(),
            'legacy_first_certified_on' => $this->record->legacy_first_certified_on?->toDateString(),
        ];

        $photo = $data['attachments']['gambar'][0] ?? null;
        data_set($data, 'attachments.gambar', $photo);
        data_set($data, 'attachment_names.gambar', $this->record->attachment_names['gambar'][$photo] ?? null);

        return $data;
    }

    /**
     * @param  TpcCertificateApplication  $record
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $photo = $data['attachments']['gambar'] ?? null;
        $data['attachment_names']['gambar'] = $photo ? [$photo => $data['attachment_names']['gambar'] ?? basename($photo)] : [];

        try {
            CertificateWorkflow::saveDraft(auth()->user(), $record, $data);
        } catch (ValidationException $exception) {
            throw $this->formErrors($exception, 'Draf tidak dapat disimpan');
        }

        return $record;
    }

    protected function getRedirectUrl(): ?string
    {
        return null;
    }

    /**
     * Whatever has been typed is saved first, so nothing is lost when the form turns out to be incomplete.
     */
    private function submitApplication(): void
    {
        $isCorrection = $this->isCorrection();
        $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

        try {
            CertificateWorkflow::submit(auth()->user(), $this->record);
        } catch (ValidationException $exception) {
            throw $this->formErrors($exception, 'Permohonan belum lengkap');
        }

        Notification::make()
            ->title('Permohonan dihantar')
            ->body("No. rujukan {$this->record->reference_no}. ".($isCorrection
                ? 'Unit TPC akan menyemaknya semula.'
                : 'Buat bayaran proses supaya Unit TPC boleh menyemaknya.'))
            ->success()
            ->send();

        $this->leaveSubmittedForm(TpcCertificateApplicationResource::getUrl('view', ['record' => $this->record]));
    }

    private function isCorrection(): bool
    {
        return $this->record->status === TpcCertificateApplication::STATUS_INCOMPLETE;
    }
}
