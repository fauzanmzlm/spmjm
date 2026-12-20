<?php

namespace App\Filament\Resources\TrainingTypes\Schemas;

use App\Support\Labels;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TrainingTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label(Labels::titleCase('Kod'))->required(),
            TextInput::make('name')->label(Labels::titleCase('Nama'))->required(),
            Toggle::make('is_mandatory')->label(Labels::titleCase('Wajib')),
            TextInput::make('validity_months')->label(Labels::titleCase('Tempoh sah (bulan)'))->numeric(),
            Toggle::make('is_active')->label(Labels::titleCase('Aktif'))->default(true),
        ]);
    }
}
