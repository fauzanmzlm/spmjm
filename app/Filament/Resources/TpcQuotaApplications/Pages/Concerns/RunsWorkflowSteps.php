<?php

namespace App\Filament\Resources\TpcQuotaApplications\Pages\Concerns;

use Closure;
use Filament\Notifications\Notification;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * Lets the buttons of an application's page take one step of its TPC workflow.
 */
trait RunsWorkflowSteps
{
    /**
     * Run one step of the workflow, then reload so the page and the menu badges show the new state. A refused step,
     * such as one already taken by a colleague, is explained the same way.
     *
     * @param  Closure(): void  $step
     * @param  string|Closure(): string  $successMessage
     */
    private function change(Closure $step, string|Closure $successMessage): void
    {
        try {
            $step();
            Notification::make()->title(value($successMessage))->success()->send();
        } catch (ValidationException $exception) {
            Notification::make()->title(Arr::first(Arr::flatten($exception->errors())))->danger()->persistent()->send();
        }

        $this->redirect(static::getResource()::getUrl('view', ['record' => $this->record]));
    }
}
