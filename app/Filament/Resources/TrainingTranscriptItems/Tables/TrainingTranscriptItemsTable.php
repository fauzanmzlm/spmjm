<?php

namespace App\Filament\Resources\TrainingTranscriptItems\Tables;

use App\Support\Labels;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TrainingTranscriptItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sort_order')->label(Labels::titleCase('Bil.'))->sortable(),
                TextColumn::make('name')->label(Labels::titleCase('Latihan'))->searchable(),
                TextColumn::make('ljm_duration')->label(Labels::titleCase('Masa LJM')),
                TextColumn::make('unit')->label(Labels::titleCase('Unit')),
                TextColumn::make('group')
                    ->label(Labels::titleCase('Kumpulan'))
                    ->formatStateUsing(fn (string $state): string => Labels::titleCase(match ($state) {
                        'teori' => 'Teori',
                        'sains' => 'Sains',
                        'amali' => 'Amali',
                        default => $state,
                    })),
            ])
            ->defaultSort('sort_order')
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
