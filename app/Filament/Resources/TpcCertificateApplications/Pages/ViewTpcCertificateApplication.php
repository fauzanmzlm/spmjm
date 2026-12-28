<?php

namespace App\Filament\Resources\TpcCertificateApplications\Pages;

use App\Filament\Resources\TpcCertificateApplications\TpcCertificateApplicationResource;
use App\Models\TpcCertificateApplication;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

/**
 * @property TpcCertificateApplication $record
 */
class ViewTpcCertificateApplication extends ViewRecord
{
    protected static string $resource = TpcCertificateApplicationResource::class;

    public function getTitle(): string|Htmlable
    {
        return $this->record->reference_no ?? 'Draf permohonan';
    }

    /**
     * The record holds the TPC unit's review, so none of it is sent to the browser as form data.
     */
    protected function fillForm(): void {}
}
