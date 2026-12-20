<?php

namespace App\Filament\Resources\AcademicQualifications\Pages;

use App\Filament\Resources\AcademicQualifications\AcademicQualificationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAcademicQualifications extends ListRecords
{
    protected static string $resource = AcademicQualificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
