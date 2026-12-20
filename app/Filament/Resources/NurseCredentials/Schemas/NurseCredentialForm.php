<?php

namespace App\Filament\Resources\NurseCredentials\Schemas;

use App\Support\Labels;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class NurseCredentialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('nurse_id')->label(Labels::titleCase('Jururawat'))->relationship('nurse', 'name')->searchable()->required(),
            TextInput::make('procedure_name')->label(Labels::titleCase('Prosedur'))->required(),
            Select::make('specialization_id')->label(Labels::titleCase('Pos Basik'))->relationship('specialization', 'name'),
            Select::make('ward_id')->label(Labels::titleCase('Wad'))->relationship('ward', 'name'),
            Select::make('privilege_level')->label(Labels::titleCase('Tahap'))->options(['supervised' => 'Diselia', 'independent' => 'Bebas']),
            DatePicker::make('granted_at')->label(Labels::titleCase('Diberi')),
            DatePicker::make('reassessment_date')->label(Labels::titleCase('Penilaian semula')),
            Select::make('status')->label(Labels::titleCase('Status'))->options(['aktif' => 'Aktif', 'tamat' => 'Tamat']),
        ]);
    }
}
