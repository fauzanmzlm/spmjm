<?php

namespace App\Filament\Resources\TrainingTranscriptItems\Schemas;

use App\Support\Labels;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TrainingTranscriptItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('sort_order')
                ->label(Labels::titleCase('Bil.'))
                ->numeric()
                ->required()
                ->unique(ignoreRecord: true)
                ->minValue(1),
            TextInput::make('name')
                ->label(Labels::titleCase('Latihan'))
                ->required(),
            TextInput::make('ljm_duration')
                ->label(Labels::titleCase('Masa LJM'))
                ->numeric()
                ->required()
                ->minValue(0),
            Select::make('unit')
                ->label(Labels::titleCase('Unit'))
                ->options([
                    'J' => 'J',
                    'M' => 'M',
                ])
                ->required(),
            Select::make('group')
                ->label(Labels::titleCase('Kumpulan'))
                ->options([
                    'teori' => Labels::titleCase('Teori'),
                    'sains' => Labels::titleCase('Sains'),
                    'amali' => Labels::titleCase('Amali'),
                ])
                ->required(),
        ]);
    }
}
