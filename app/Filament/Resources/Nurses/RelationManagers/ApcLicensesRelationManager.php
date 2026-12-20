<?php

namespace App\Filament\Resources\Nurses\RelationManagers;

use App\Filament\Resources\Nurses\RelationManagers\Concerns\ViewsNurseRelation;
use App\Models\Nurse;
use App\Support\Labels;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ApcLicensesRelationManager extends RelationManager
{
    use ViewsNurseRelation;

    protected static string $relationship = 'apcLicenses';

    protected static ?string $title = 'Maklumat APC & Perkhidmatan';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static bool $isLazy = false;

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('apcType'))
            ->columns([
                TextColumn::make('row_index')
                    ->label(Labels::titleCase('Bil.'))
                    ->rowIndex(),
                TextColumn::make('year')
                    ->label(Labels::titleCase('Tahun'))
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('license_no')
                    ->label(Labels::titleCase('No. APC'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('issued_at')
                    ->label(Labels::titleCase('Tarikh APC'))
                    ->date('d/m/Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('practice_place')
                    ->label(Labels::titleCase('Tempat amalan'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('fax')
                    ->label(Labels::titleCase('Fax'))
                    ->placeholder('-')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('apcType.name')
                    ->label(Labels::titleCase('Jenis APC'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('cpd_points')
                    ->label(Labels::titleCase('CPD point'))
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->label(Labels::titleCase('Status'))
                    ->badge()
                    ->placeholder('-')
                    ->formatStateUsing(fn (?string $state): string => Labels::licenseStatus($state))
                    ->color(fn (?string $state): string => match ($state) {
                        'aktif' => 'success',
                        'luput' => 'warning',
                        default => 'gray',
                    })
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('year')
                    ->label(Labels::titleCase('Tahun'))
                    ->options(function (): array {
                        /** @var Nurse $nurse */
                        $nurse = $this->getOwnerRecord();

                        return $nurse->apcLicenses()
                            ->whereNotNull('year')
                            ->orderByDesc('year')
                            ->distinct()
                            ->pluck('year', 'year')
                            ->all();
                    }),
                SelectFilter::make('apc_type_id')
                    ->label(Labels::titleCase('Jenis APC'))
                    ->relationship('apcType', 'name'),
                SelectFilter::make('status')
                    ->label(Labels::titleCase('Status'))
                    ->options([
                        'aktif' => 'Aktif',
                        'luput' => 'Luput',
                        'digantung' => 'Digantung',
                    ]),
            ])
            ->defaultSort('year', 'desc')
            ->emptyStateHeading('Tiada rekod APC.');
    }
}
