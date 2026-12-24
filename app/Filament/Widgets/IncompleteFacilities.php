<?php

namespace App\Filament\Widgets;

use App\Filament\Exports\DataQualityFacilityExporter;
use App\Filament\Resources\Facilities\FacilityResource;
use App\Models\Facility;
use App\Support\AccessScope;
use App\Support\Labels;
use App\Support\StatisticsDataQuality;
use Filament\Actions\Action;
use Filament\Actions\ExportAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class IncompleteFacilities extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return StatisticsDataQuality::incompleteFacilities(auth()->user())->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(Labels::titleCase('Fasiliti belum lengkap'))
            ->query(fn (): Builder => StatisticsDataQuality::incompleteFacilities(auth()->user()))
            ->columns([
                TextColumn::make('row_index')
                    ->label(Labels::titleCase('Bil.'))
                    ->rowIndex(),
                TextColumn::make('code')
                    ->label(Labels::titleCase('Kod'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('name')
                    ->label(Labels::titleCase('Nama'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('missing')
                    ->label(Labels::titleCase('Maklumat belum lengkap'))
                    ->badge()
                    ->state(fn (Facility $record): array => StatisticsDataQuality::missingFacilityFields($record))
                    ->formatStateUsing(fn (string $state): string => 'Tiada '.strtolower($state))
                    ->color(fn (string $state): string => StatisticsDataQuality::FACILITY_FIELD_COLORS[$state] ?? 'gray')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('missing')
                    ->label(Labels::titleCase('Maklumat belum lengkap'))
                    ->options([
                        'Negeri' => 'Negeri',
                        'Jenis' => 'Jenis',
                        'Sektor' => 'Sektor',
                    ])
                    ->query(function (Builder $query, array $data): void {
                        $field = $data['value'] ?? null;

                        if (! is_string($field) || ! array_key_exists($field, StatisticsDataQuality::FACILITY_FIELD_COLORS)) {
                            return;
                        }

                        StatisticsDataQuality::applyMissingFacilityField($query, $field);
                    }),
            ])
            ->recordActions([
                Action::make('kemaskini')
                    ->label('Kemaskini')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->url(fn (Facility $record): string => FacilityResource::getUrl('edit', ['record' => $record]))
                    ->visible(fn (): bool => AccessScope::canManageSettings(auth()->user())),
            ])
            ->headerActions([
                ExportAction::make()
                    ->exporter(DataQualityFacilityExporter::class)
                    ->label(Labels::titleCase('Eksport fasiliti'))
                    ->modalHeading(Labels::titleCase('Eksport fasiliti'))
                    ->visible(fn (): bool => AccessScope::canExport(auth()->user())),
            ])
            ->defaultSort('name')
            ->emptyStateHeading('Tiada fasiliti belum lengkap.');
    }
}
