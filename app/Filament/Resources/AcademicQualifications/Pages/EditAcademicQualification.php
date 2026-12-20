<?php

namespace App\Filament\Resources\AcademicQualifications\Pages;

use App\Filament\Resources\AcademicQualifications\AcademicQualificationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAcademicQualification extends EditRecord
{
    protected static string $resource = AcademicQualificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
