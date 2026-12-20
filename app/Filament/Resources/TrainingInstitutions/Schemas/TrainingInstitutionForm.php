<?php

namespace App\Filament\Resources\TrainingInstitutions\Schemas;

use App\Support\Labels;
use App\Support\NurseProfileLookupCatalog;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TrainingInstitutionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label(Labels::titleCase('Kod'))->required(),
            TextInput::make('name')->label(Labels::titleCase('Nama'))->required(),
            Select::make('type')
                ->label(Labels::titleCase('Jenis'))
                ->options(NurseProfileLookupCatalog::institutionTypes())
                ->required(),
            Toggle::make('is_active')->label(Labels::titleCase('Aktif'))->default(true),
        ]);
    }
}
