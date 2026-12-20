<?php

namespace App\Filament\Resources\Nurses\Tables;

use App\Filament\Exports\NurseExporter;
use App\Filament\Imports\NurseImporter;
use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\Labels;
use App\Support\LicenseRules;
use Filament\Actions\ExportAction;
use Filament\Actions\ImportAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class NursesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('row_index')
                    ->label(Labels::titleCase('Bil.'))
                    ->rowIndex(),
                TextColumn::make('name')->label(Labels::titleCase('Nama'))->searchable()->sortable()->weight('bold')
                    ->description(fn (Nurse $record): string => $record->staff_no),
                TextColumn::make('ic_no')->label(Labels::titleCase('No. KP'))->sortable()
                    ->formatStateUsing(fn (?string $state, Nurse $record): string => AccessScope::maskIc($state, auth()->user(), $record)),
                TextColumn::make('grade.name')->label(Labels::titleCase('Jawatan / Gred'))->sortable()->toggleable(),
                TextColumn::make('ward.name')->label(Labels::titleCase('Wad'))->sortable()->description(fn (Nurse $record): ?string => $record->facility?->name),
                TextColumn::make('employment_status')->label(Labels::titleCase('Taraf'))->badge()->sortable()
                    ->formatStateUsing(fn (?string $state): string => Labels::employment($state)),
                TextColumn::make('license_status')->label(Labels::titleCase('APC / TPC'))
                    ->state(fn (Nurse $record): string => LicenseRules::statusLabel($record))
                    ->badge()
                    ->color(fn (Nurse $record): string => $record->canPractice() ? 'success' : 'danger'),
                TextColumn::make('completeness_score')->label(Labels::titleCase('Kelengkapan'))->suffix('%')->sortable(),
                TextColumn::make('practice')->label(Labels::titleCase('Amalan'))
                    ->state(fn (Nurse $record): string => $record->practiceLabel())
                    ->badge()
                    ->color(fn (Nurse $record): string => $record->canPractice() ? 'success' : 'danger'),
            ])
            ->filters([
                SelectFilter::make('ward_id')->label(Labels::titleCase('Wad'))->relationship('ward', 'name'),
                SelectFilter::make('grade_id')->label(Labels::titleCase('Gred'))->relationship('grade', 'name'),
                SelectFilter::make('employment_status')->label(Labels::titleCase('Taraf'))->options([
                    'tetap' => 'Tetap',
                    'kontrak' => 'Kontrak',
                    'sementara' => 'Sementara',
                ]),
                TernaryFilter::make('requires_tpc')->label(Labels::titleCase('TPC')),
            ])
            ->recordActions([
                ViewAction::make()->label('Lihat'),
            ])
            ->headerActions([
                ImportAction::make()->importer(NurseImporter::class)->visible(fn (): bool => AccessScope::canManageRecords(auth()->user())),
                ExportAction::make()->exporter(NurseExporter::class)->visible(fn (): bool => AccessScope::canExport(auth()->user())),
            ])
            ->defaultSort('name');
    }
}
