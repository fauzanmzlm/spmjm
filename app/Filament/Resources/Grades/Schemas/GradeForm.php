<?php

namespace App\Filament\Resources\Grades\Schemas;

use App\Support\Labels;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class GradeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('service_scheme_id')
                ->label(Labels::titleCase('Skim Perkhidmatan'))
                ->relationship('serviceScheme', 'name')
                ->searchable()
                ->required(),
            TextInput::make('code')->label(Labels::titleCase('Kod'))->required(),
            TextInput::make('ssm_code')->label(Labels::titleCase('Kod SSM')),
            TextInput::make('sspa_code')->label(Labels::titleCase('Kod SSPA')),
            TextInput::make('name')->label(Labels::titleCase('Nama'))->required(),
            Toggle::make('is_active')->label(Labels::titleCase('Aktif'))->default(true),
        ]);
    }
}
