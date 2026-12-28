<?php

namespace App\Filament\Resources\TpcQuotaApplications\Pages\Concerns;

use Filament\Notifications\Notification;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * Shows what a TPC workflow refused on the form that was filled in.
 */
trait ShowsWorkflowErrors
{
    protected function onValidationError(ValidationException $exception): void
    {
        $this->notifyInvalid('Semak semula isian');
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
     * Go to the next page once the form has been submitted. The upload fields let go of their files first: they would
     * otherwise ask this page for them again, and it answers with an error because the form can no longer be edited.
     */
    private function leaveSubmittedForm(string $url): void
    {
        Arr::forget($this->data, 'attachments');

        $this->redirect($url);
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
