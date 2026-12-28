<?php

namespace App\Filament\Resources\NurseLicenses\Tables;

use App\Models\NurseLicense;
use App\Support\Labels;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class NurseLicensesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nurse.name')->label(Labels::titleCase('Jururawat'))->searchable(),
                TextColumn::make('licenseType.code')->label(Labels::titleCase('Jenis'))->badge(),
                TextColumn::make('license_no')->label(Labels::titleCase('Nombor'))->searchable(),
                TextColumn::make('expires_at')->label(Labels::titleCase('Luput'))->date()->sortable(),
                TextColumn::make('status')->label(Labels::titleCase('Status'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Labels::licenseStatus($state)),
            ])
            ->filters([
                SelectFilter::make('license_type_id')->label(Labels::titleCase('Jenis'))->relationship('licenseType', 'name'),
                SelectFilter::make('status')->label(Labels::titleCase('Status'))->options(NurseLicense::STATUSES),
            ])
            ->recordActions([EditAction::make()]);
    }
}
