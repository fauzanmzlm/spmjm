<?php

namespace App\Filament\Resources\Nurses\RelationManagers;

use App\Filament\Resources\Nurses\RelationManagers\Concerns\ViewsNurseRelation;
use App\Models\Nurse;
use App\Models\NurseQualification;
use App\Support\Labels;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProfessionalQualificationsRelationManager extends RelationManager
{
    use ViewsNurseRelation;

    protected static string $relationship = 'professionalQualifications';

    protected static ?string $title = 'Kelayakan Ikhtisas';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedAcademicCap;

    protected static bool $isLazy = false;

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->description('Kelayakan profesional dan bidang berkaitan.')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('qualificationLevel'))
            ->columns([
                TextColumn::make('row_index')
                    ->label(Labels::titleCase('Bil.'))
                    ->rowIndex(),
                TextColumn::make('qualification_name')
                    ->label(Labels::titleCase('Tahap kelayakan'))
                    ->state(fn (NurseQualification $record): string => $record->qualificationName())
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $query) use ($search): void {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhereHas(
                                    'qualificationLevel',
                                    fn (Builder $query): Builder => $query->where('name', 'like', "%{$search}%"),
                                );
                        });
                    })
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('name', $direction))
                    ->toggleable(),
                TextColumn::make('field')
                    ->label(Labels::titleCase('Bidang'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('qualified_at')
                    ->label(Labels::titleCase('Tarikh kelayakan'))
                    ->date('d/m/Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('field')
                    ->label(Labels::titleCase('Bidang'))
                    ->options(function (): array {
                        /** @var Nurse $nurse */
                        $nurse = $this->getOwnerRecord();

                        return $nurse->professionalQualifications()
                            ->whereNotNull('field')
                            ->where('field', '!=', '')
                            ->orderBy('field')
                            ->distinct()
                            ->pluck('field', 'field')
                            ->all();
                    }),
                SelectFilter::make('year')
                    ->label(Labels::titleCase('Tahun'))
                    ->options(function (): array {
                        /** @var Nurse $nurse */
                        $nurse = $this->getOwnerRecord();

                        return $nurse->professionalQualifications()
                            ->whereNotNull('year')
                            ->orderByDesc('year')
                            ->distinct()
                            ->pluck('year', 'year')
                            ->all();
                    }),
            ])
            ->defaultSort('qualified_at', 'desc')
            ->emptyStateHeading('Tiada rekod kelayakan ikhtisas.');
    }
}
