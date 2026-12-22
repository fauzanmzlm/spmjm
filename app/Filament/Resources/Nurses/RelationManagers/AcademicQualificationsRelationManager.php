<?php

namespace App\Filament\Resources\Nurses\RelationManagers;

use App\Filament\Resources\Nurses\RelationManagers\Concerns\ManagesNurseProfileRecords;
use App\Filament\Resources\Nurses\RelationManagers\Concerns\ViewsNurseRelation;
use App\Models\AcademicQualification;
use App\Models\Nurse;
use App\Models\NurseQualification;
use App\Support\AuditLogger;
use App\Support\Labels;
use App\Support\LookupOptions;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AcademicQualificationsRelationManager extends RelationManager
{
    use ManagesNurseProfileRecords;
    use ViewsNurseRelation;

    protected static string $relationship = 'academicQualifications';

    protected static ?string $title = 'Kelayakan Akademik';

    protected static ?string $modelLabel = 'Kelayakan akademik';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedAcademicCap;

    protected static bool $isLazy = false;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('academic_qualification_id')
                ->label(Labels::titleCase('Nama kelayakan'))
                ->options(function (): array {
                    $record = $this->getMountedTableActionRecord();

                    return LookupOptions::active(
                        AcademicQualification::class,
                        $record instanceof NurseQualification ? $record->academic_qualification_id : null,
                    );
                })
                ->searchable()
                ->required(),
            DatePicker::make('qualified_at')->label(Labels::titleCase('Tarikh kelayakan')),
        ]);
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
            ->emptyStateHeading('Tiada rekod kelayakan akademik.')
            ->headerActions([
                $this->editPageAction(CreateAction::make())
                    ->mutateFormDataUsing(fn (array $data, CreateAction $action): array => $this->qualificationPayload(
                        AcademicQualification::class,
                        NurseQualification::KIND_AKADEMIK,
                        'academic_qualification_id',
                        $data,
                        null,
                        $action,
                        'Kelayakan akademik tidak aktif.',
                    ))
                    ->after(function (NurseQualification $record): void {
                        AuditLogger::log('create', $record);
                    }),
            ])
            ->recordActions([
                $this->editPageAction(EditAction::make())
                    ->mutateFormDataUsing(function (array $data, EditAction $action): array {
                        $record = $this->mountedQualification();

                        return $this->qualificationPayload(
                            AcademicQualification::class,
                            NurseQualification::KIND_AKADEMIK,
                            'academic_qualification_id',
                            $data,
                            $record->academic_qualification_id,
                            $action,
                            'Kelayakan akademik tidak aktif.',
                        );
                    })
                    ->after(function (NurseQualification $record): void {
                        AuditLogger::log('update', $record);
                    }),
                $this->editPageAction(DeleteAction::make())
                    ->before(function (NurseQualification $record): void {
                        AuditLogger::log('delete', $record);
                    }),
            ]);
    }

    private function mountedQualification(): NurseQualification
    {
        $record = $this->getMountedTableActionRecord();
        abort_unless($record instanceof NurseQualification, 404);

        return $record;
    }
}
