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

class AcademicQualificationsRelationManager extends RelationManager
{
    use ViewsNurseRelation;

    protected static string $relationship = 'academicQualifications';

    protected static ?string $title = 'Kelayakan Akademik';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedAcademicCap;

    protected static bool $isLazy = false;

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->description('Kelayakan akademik yang direkodkan.')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('academicQualification'))
            ->columns([
                TextColumn::make('row_index')
                    ->label(Labels::titleCase('Bil.'))
                    ->rowIndex(),
                TextColumn::make('qualification_name')
                    ->label(Labels::titleCase('Nama kelayakan'))
                    ->state(fn (NurseQualification $record): string => $record->qualificationName())
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $query) use ($search): void {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhereHas(
                                    'academicQualification',
                                    fn (Builder $query): Builder => $query->where('name', 'like', "%{$search}%"),
                                );
                        });
                    })
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('name', $direction))
                    ->toggleable(),
                TextColumn::make('qualified_at')
                    ->label(Labels::titleCase('Tarikh kelayakan'))
                    ->date('d/m/Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('year')
                    ->label(Labels::titleCase('Tahun'))
                    ->options(function (): array {
                        /** @var Nurse $nurse */
                        $nurse = $this->getOwnerRecord();

                        return $nurse->academicQualifications()
                            ->whereNotNull('year')
                            ->orderByDesc('year')
                            ->distinct()
                            ->pluck('year', 'year')
                            ->all();
                    }),
            ])
            ->defaultSort('qualified_at', 'desc')
            ->emptyStateHeading('Tiada rekod kelayakan akademik.');
    }
}
