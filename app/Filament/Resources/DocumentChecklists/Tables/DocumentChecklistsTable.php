<?php

namespace App\Filament\Resources\DocumentChecklists\Tables;

use App\Support\Labels;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DocumentChecklistsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('documentType.name')->label(Labels::titleCase('Dokumen')),
                TextColumn::make('grade.name')->label(Labels::titleCase('Gred')),
                TextColumn::make('category')->label(Labels::titleCase('Kategori')),
                TextColumn::make('licenseType.code')->label(Labels::titleCase('Lesen')),
                IconColumn::make('is_required')->label(Labels::titleCase('Wajib'))->boolean(),
            ])
            ->defaultSort('id')
            ->defaultPaginationPageOption(25)
            ->recordActions([EditAction::make()]);
    }
}
