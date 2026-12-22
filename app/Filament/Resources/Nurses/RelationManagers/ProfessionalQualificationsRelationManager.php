<?php

namespace App\Filament\Resources\Nurses\RelationManagers;

use App\Filament\Resources\Nurses\RelationManagers\Concerns\ManagesNurseProfileRecords;
use App\Filament\Resources\Nurses\RelationManagers\Concerns\ViewsNurseRelation;
use App\Models\Nurse;
use App\Models\NurseQualification;
use App\Models\QualificationLevel;
use App\Support\AuditLogger;
use App\Support\Labels;
use App\Support\LookupOptions;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProfessionalQualificationsRelationManager extends RelationManager
{
    use ManagesNurseProfileRecords;
    use ViewsNurseRelation;

    protected static string $relationship = 'professionalQualifications';

    protected static ?string $title = 'Kelayakan Ikhtisas';

    protected static ?string $modelLabel = 'Kelayakan ikhtisas';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedAcademicCap;

    protected static bool $isLazy = false;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('qualification_level_id')
                ->label(Labels::titleCase('Tahap kelayakan'))
                ->options(function (): array {
                    $record = $this->getMountedTableActionRecord();

                    return LookupOptions::qualificationLevels(
                        $record instanceof NurseQualification ? $record->qualification_level_id : null,
                    );
                })
                ->searchable()
                ->required(),
            TextInput::make('field')->label(Labels::titleCase('Bidang'))->maxLength(255),
            DatePicker::make('qualified_at')->label(Labels::titleCase('Tarikh kelayakan')),
        ]);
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
            ->emptyStateHeading('Tiada rekod kelayakan ikhtisas.')
            ->headerActions([
                $this->editPageAction(CreateAction::make())
                    ->mutateFormDataUsing(fn (array $data, CreateAction $action): array => $this->qualificationPayload(
                        QualificationLevel::class,
                        NurseQualification::KIND_IKHTISAS,
                        'qualification_level_id',
                        $data,
                        null,
                        $action,
                        'Tahap kelayakan tidak aktif.',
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
                            QualificationLevel::class,
                            NurseQualification::KIND_IKHTISAS,
                            'qualification_level_id',
                            $data,
                            $record->qualification_level_id,
                            $action,
                            'Tahap kelayakan tidak aktif.',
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
