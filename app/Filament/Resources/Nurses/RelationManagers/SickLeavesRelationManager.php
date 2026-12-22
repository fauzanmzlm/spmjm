<?php

namespace App\Filament\Resources\Nurses\RelationManagers;

use App\Filament\Resources\Nurses\RelationManagers\Concerns\ManagesNurseProfileRecords;
use App\Filament\Resources\Nurses\RelationManagers\Concerns\ViewsNurseRelation;
use App\Models\Nurse;
use App\Models\NurseSickLeave;
use App\Support\AuditLogger;
use App\Support\Labels;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SickLeavesRelationManager extends RelationManager
{
    use ManagesNurseProfileRecords;
    use ViewsNurseRelation;

    protected static string $relationship = 'sickLeaves';

    protected static ?string $title = 'Cuti Sakit';

    protected static ?string $modelLabel = 'Cuti sakit';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedHeart;

    protected static bool $isLazy = false;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('description')->label(Labels::titleCase('Keterangan'))->required()->maxLength(255),
            DatePicker::make('started_on')->label(Labels::titleCase('Tarikh Mula'))->required(),
            DatePicker::make('ended_on')
                ->label(Labels::titleCase('Tarikh Tamat'))
                ->required()
                ->afterOrEqual('started_on')
                ->validationMessages([
                    'after_or_equal' => 'Tarikh Tamat mesti pada atau selepas Tarikh Mula.',
                ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('row_index')
                    ->label(Labels::titleCase('Bil.'))
                    ->rowIndex(),
                TextColumn::make('description')
                    ->label(Labels::titleCase('Keterangan'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('started_on')
                    ->label(Labels::titleCase('Tarikh Mula'))
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('ended_on')
                    ->label(Labels::titleCase('Tarikh Tamat'))
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('duration_days')
                    ->label(Labels::titleCase('Tempoh (Hari)'))
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('year')
                    ->label(Labels::titleCase('Tahun'))
                    ->options(function (): array {
                        /** @var Nurse $nurse */
                        $nurse = $this->getOwnerRecord();

                        return $nurse->sickLeaves()
                            ->orderByDesc('started_on')
                            ->get(['started_on'])
                            ->mapWithKeys(function (NurseSickLeave $record): array {
                                $year = $record->started_on?->year;

                                return $year ? [$year => (string) $year] : [];
                            })
                            ->all();
                    })
                    ->query(function (Builder $query, array $data): void {
                        $year = $data['value'] ?? null;

                        if (filled($year)) {
                            $query->whereYear('started_on', $year);
                        }
                    }),
            ])
            ->defaultSort('started_on', 'desc')
            ->emptyStateHeading('Tiada rekod cuti sakit.')
            ->headerActions([
                $this->editPageAction(CreateAction::make())
                    ->after(function (NurseSickLeave $record): void {
                        AuditLogger::log('create', $record);
                    }),
            ])
            ->recordActions([
                $this->editPageAction(EditAction::make())
                    ->after(function (NurseSickLeave $record): void {
                        AuditLogger::log('update', $record);
                    }),
                $this->editPageAction(DeleteAction::make())
                    ->before(function (NurseSickLeave $record): void {
                        AuditLogger::log('delete', $record);
                    }),
            ]);
    }
}
