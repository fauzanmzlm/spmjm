<?php

namespace App\Filament\Resources\RegistrationApplications\Pages;

use App\Filament\Concerns\ShowsWorkflowErrors;
use App\Filament\Resources\RegistrationApplications\RegistrationApplicationResource;
use App\Models\RegistrationApplication;
use App\Support\Registration\RegistrationWorkflow;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * @property RegistrationApplication $record
 */
class EditRegistrationApplication extends EditRecord
{
    use ShowsWorkflowErrors;

    /**
     * Who checks an application of each kind first.
     *
     * @var array<string, string>
     */
    private const REVIEWERS = [
        'NA' => 'Matron atau HR',
        'NR' => 'Unit APC',
    ];

    protected static string $resource = RegistrationApplicationResource::class;

    public static bool $formActionsAreSticky = true;

    public function getTitle(): string|Htmlable
    {
        return RegistrationApplication::KINDS[$this->record->kind];
    }

    public function getSubheading(): string|Htmlable|null
    {
        return implode(' · ', array_filter([$this->record->reference_no, $this->record->statusLabel()]));
    }

    public function getBreadcrumbs(): array
    {
        return [
            RegistrationApplicationResource::listUrl($this->record->kind) => RegistrationApplication::KINDS[$this->record->kind],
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
            ->modalHeading('Hantar permohonan ini?')
            ->modalDescription(self::REVIEWERS[$this->record->kind].' akan menyemaknya. Selepas dihantar, borang hanya boleh diubah jika dipulangkan.')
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
                ->visible(fn (): bool => RegistrationWorkflow::canDelete(auth()->user(), $this->record))
                ->requiresConfirmation()
                ->modalHeading('Padam draf ini?')
                ->modalDescription('Semua isian dan lampiran draf ini akan dipadam dan tidak boleh dipulihkan.')
                ->modalSubmitActionLabel('Padam')
                ->action(function (): void {
                    $kind = $this->record->kind;
                    RegistrationWorkflow::deleteDraft(auth()->user(), $this->record);

                    $this->redirect(RegistrationApplicationResource::listUrl($kind));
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
     * Only the fields the nurse fills in are sent to the browser.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return Arr::only($data, RegistrationWorkflow::DRAFT_FIELDS);
    }

    /**
     * @param  RegistrationApplication  $record
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            RegistrationWorkflow::saveDraft(auth()->user(), $record, $data);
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
        $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

        try {
            RegistrationWorkflow::submit(auth()->user(), $this->record);
        } catch (ValidationException $exception) {
            throw $this->formErrors($exception, 'Permohonan belum lengkap');
        }

        Notification::make()
            ->title('Permohonan dihantar')
            ->body("No. rujukan {$this->record->reference_no}. ".self::REVIEWERS[$this->record->kind].' akan menyemaknya.')
            ->success()
            ->send();

        $this->leaveSubmittedForm(RegistrationApplicationResource::getUrl('view', ['record' => $this->record]));
    }
}
