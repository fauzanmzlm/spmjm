<?php

namespace App\Filament\Resources\Nurses\RelationManagers;

use App\Filament\Resources\Nurses\RelationManagers\Concerns\ManagesNurseProfileRecords;
use App\Filament\Resources\Nurses\RelationManagers\Concerns\ViewsNurseRelation;
use App\Models\JobTitle;
use App\Models\NurseWorkExperience;
use App\Models\WorkField;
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

class WorkExperiencesRelationManager extends RelationManager
{
    use ManagesNurseProfileRecords;
    use ViewsNurseRelation;

    protected static string $relationship = 'workExperiences';

    protected static ?string $title = 'Pengalaman Bekerja';

    protected static ?string $modelLabel = 'Pengalaman bekerja';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedBriefcase;

    protected static bool $isLazy = false;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('started_on')->label(Labels::titleCase('Dari'))->required(),
            DatePicker::make('ended_on')->label(Labels::titleCase('Hingga')),
            Select::make('work_field_id')
                ->label(Labels::titleCase('Bidang'))
                ->options(function (): array {
                    $record = $this->getMountedTableActionRecord();

                    return LookupOptions::active(
                        WorkField::class,
                        $record instanceof NurseWorkExperience ? $record->work_field_id : null,
                    );
                })
                ->searchable()
                ->required(),
            Select::make('job_title_id')
                ->label(Labels::titleCase('Sebagai'))
                ->options(function (): array {
                    $record = $this->getMountedTableActionRecord();

                    return LookupOptions::active(
                        JobTitle::class,
                        $record instanceof NurseWorkExperience ? $record->job_title_id : null,
                    );
                })
                ->searchable()
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['workField', 'jobTitle']))
            ->columns([
                TextColumn::make('row_index')
                    ->label(Labels::titleCase('Bil.'))
                    ->rowIndex(),
                TextColumn::make('started_on')
                    ->label(Labels::titleCase('Dari'))
                    ->date('d/m/Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('ended_on')
                    ->label(Labels::titleCase('Hingga'))
                    ->date('d/m/Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('workField.name')
                    ->label(Labels::titleCase('Bidang'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('jobTitle.name')
                    ->label(Labels::titleCase('Sebagai'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('work_field_id')
                    ->label(Labels::titleCase('Bidang'))
                    ->relationship('workField', 'name'),
                SelectFilter::make('job_title_id')
                    ->label(Labels::titleCase('Sebagai'))
                    ->relationship('jobTitle', 'name'),
            ])
            ->defaultSort('started_on', 'desc')
            ->emptyStateHeading('Tiada rekod pengalaman bekerja.')
            ->headerActions([
                $this->editPageAction(CreateAction::make())
                    ->after(function (NurseWorkExperience $record): void {
                        AuditLogger::log('create', $record);
                    }),
            ])
            ->recordActions([
                $this->editPageAction(EditAction::make())
                    ->after(function (NurseWorkExperience $record): void {
                        AuditLogger::log('update', $record);
                    }),
                $this->editPageAction(DeleteAction::make())
                    ->before(function (NurseWorkExperience $record): void {
                        AuditLogger::log('delete', $record);
                    }),
            ]);
    }
}
