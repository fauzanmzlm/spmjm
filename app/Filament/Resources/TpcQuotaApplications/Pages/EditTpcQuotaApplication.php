<?php

namespace App\Filament\Resources\TpcQuotaApplications\Pages;

use App\Filament\Resources\TpcQuotaApplications\TpcQuotaApplicationResource;
use App\Models\TpcQuotaApplication;
use App\Support\Tpc\QuotaWorkflow;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * @property TpcQuotaApplication $record
 */
class EditTpcQuotaApplication extends EditRecord
{
    protected static string $resource = TpcQuotaApplicationResource::class;

    public static bool $formActionsAreSticky = true;

    public function getTitle(): string|Htmlable
    {
        return TpcQuotaApplication::TYPES[$this->record->type];
    }

    public function getSubheading(): string|Htmlable|null
    {
        return implode(' · ', array_filter([
            $this->record->reference_no,
            $this->record->facility->name,
            $this->record->statusLabelFor(auth()->user()),
        ]));
    }

    public function getBreadcrumbs(): array
    {
        return [
            TpcQuotaApplicationResource::listUrl($this->record->type) => TpcQuotaApplication::TYPES[$this->record->type],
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
            ->modalDescription('Selepas dihantar, borang hanya boleh diubah jika Unit TPC memulangkannya.')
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
                ->visible(fn (): bool => QuotaWorkflow::canDelete(auth()->user(), $this->record))
                ->requiresConfirmation()
                ->modalHeading('Padam draf ini?')
                ->modalDescription('Semua isian dan lampiran draf ini akan dipadam dan tidak boleh dipulihkan.')
                ->modalSubmitActionLabel('Padam')
                ->action(function (): void {
                    $type = $this->record->type;
                    QuotaWorkflow::deleteDraft(auth()->user(), $this->record);

                    $this->redirect(TpcQuotaApplicationResource::listUrl($type));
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
     * Only the fields the facility fills in are sent to the browser, never the review or the decision.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [
            ...Arr::only($data, QuotaWorkflow::DRAFT_FIELDS),
            'legacy_expires_on' => $this->record->legacy_expires_on?->toDateString(),
        ];
    }

    /**
     * @param  TpcQuotaApplication  $record
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            QuotaWorkflow::saveDraft(auth()->user(), $record, $data);
        } catch (ValidationException $exception) {
            throw $this->formErrors($exception, 'Draf tidak dapat disimpan');
        }

        return $record;
    }

    protected function getRedirectUrl(): ?string
    {
        return null;
    }

    protected function onValidationError(ValidationException $exception): void
    {
        $this->notifyInvalid('Semak semula isian');
    }

    /**
     * Whatever has been typed is saved first, so nothing is lost when the form turns out to be incomplete.
     */
    private function submitApplication(): void
    {
        $type = $this->record->type;
        $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

        try {
            QuotaWorkflow::submit(auth()->user(), $this->record);
        } catch (ValidationException $exception) {
            throw $this->formErrors($exception, 'Permohonan belum lengkap');
        }

        Notification::make()
            ->title('Permohonan dihantar')
            ->body("No. rujukan {$this->record->reference_no}. Unit TPC akan menyemaknya.")
            ->success()
            ->send();

        $this->redirect(TpcQuotaApplicationResource::listUrl($type));
    }

    /**
     * Show the workflow's errors on the matching fields, or as a notification when they concern no field.
     */
    private function formErrors(ValidationException $exception, string $title): ValidationException
    {
        $errors = $exception->errors();
        $blocks = Arr::only($errors, ['kelayakan', 'status']);

        if ($blocks !== []) {
            Notification::make()->title(Arr::first(Arr::flatten($blocks)))->danger()->persistent()->send();
        } else {
            $this->notifyInvalid($title);
            $this->dispatch('form-validation-error', livewireId: $this->getId());
        }

        $fieldErrors = [];

        foreach ($errors as $field => $messages) {
            $fieldErrors[$this->statePathOf($field)] = $messages;
        }

        return ValidationException::withMessages($fieldErrors);
    }

    /**
     * List rows are numbered on the record but keyed by random IDs in the form.
     */
    private function statePathOf(string $field): string
    {
        $path = 'data';

        foreach (explode('.', $field) as $segment) {
            $state = data_get($this, $path);

            if (ctype_digit($segment) && is_array($state)) {
                $segment = array_keys($state)[(int) $segment] ?? $segment;
            }

            $path .= ".{$segment}";
        }

        return $path;
    }

    private function notifyInvalid(string $title): void
    {
        Notification::make()->title($title)->body('Lengkapkan atau betulkan medan yang bertanda merah.')->danger()->send();
    }
}
