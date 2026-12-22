<?php

namespace App\Livewire\Nurses;

use App\Models\Nurse;
use App\Models\NurseTrainingTranscript;
use App\Models\TrainingTranscriptItem;
use App\Support\AccessScope;
use App\Support\Labels;
use App\Support\TrainingTranscript;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;

class TrainingTranscriptTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    #[Locked]
    public int $nurseId;

    #[Locked]
    public bool $editable = false;

    /**
     * @var array<int|string, int|string|null>
     */
    public array $masaCatit = [];

    public function mount(int $nurseId, bool $editable = false): void
    {
        $nurse = Nurse::query()->findOrFail($nurseId);

        abort_unless(AccessScope::canViewNurse(auth()->user(), $nurse), 403);

        $this->nurseId = $nurse->id;
        $this->editable = $editable && AccessScope::canManageRecords(auth()->user());
        $this->loadRecordedDurations();
    }

    public function kiraTranskrip(): void
    {
        abort_unless($this->editable && AccessScope::canManageRecords(auth()->user()), 403);

        $nurse = Nurse::query()->findOrFail($this->nurseId);
        TrainingTranscript::sync($nurse, $this->masaCatit);
        $nurse->unsetRelation('trainingTranscripts');
        $this->loadRecordedDurations();

        Notification::make()->title('Masa catit dikira.')->success()->send();
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->transcriptQuery())
            ->heading(Labels::titleCase('Latihan transkrip'))
            ->columns([
                TextColumn::make('sort_order')
                    ->label(Labels::titleCase('Bil.'))
                    ->sortable(),
                TextColumn::make('name')
                    ->label(Labels::titleCase('Latihan'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('ljm_duration')
                    ->label(Labels::titleCase('Masa LJM'))
                    ->formatStateUsing(fn (TrainingTranscriptItem $record): string => $record->ljmLabel())
                    ->sortable()
                    ->toggleable(),
                $this->recordedDurationColumn(),
            ])
            ->filters([
                SelectFilter::make('group')
                    ->label(Labels::titleCase('Kumpulan'))
                    ->options([
                        'teori' => Labels::titleCase('Teori'),
                        'sains' => Labels::titleCase('Sains'),
                        'amali' => Labels::titleCase('Amali'),
                    ]),
            ])
            ->defaultSort('sort_order')
            ->emptyStateHeading('Tiada rekod latihan transkrip.')
            ->recordClasses(fn (TrainingTranscriptItem $record): ?string => $record->group === 'amali'
                ? 'bg-amber-50 dark:bg-amber-500/10'
                : null);
    }

    /**
     * @return array{
     *     rows: mixed,
     *     theoryTotal: int,
     *     practicalTotal: int,
     *     nursingSciencesTotal: int
     * }
     */
    public function transcriptTotals(): array
    {
        return TrainingTranscript::present(Nurse::query()->findOrFail($this->nurseId));
    }

    #[Unexposed]
    public function render(): View
    {
        return view('livewire.nurses.training-transcript-table', [
            'transcript' => $this->transcriptTotals(),
        ]);
    }

    private function recordedDurationColumn(): Column
    {
        if ($this->editable) {
            return ViewColumn::make('recorded_duration')
                ->label(Labels::titleCase('Masa catit'))
                ->view('filament.tables.columns.transcript-recorded-duration')
                ->disabledClick()
                ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('recorded_duration', $direction))
                ->toggleable();
        }

        return TextColumn::make('recorded_duration')
            ->label(Labels::titleCase('Masa catit'))
            ->placeholder('-')
            ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('recorded_duration', $direction))
            ->toggleable();
    }

    private function loadRecordedDurations(): void
    {
        $this->masaCatit = [];

        if (! $this->editable) {
            return;
        }

        foreach (TrainingTranscript::present(Nurse::query()->findOrFail($this->nurseId))['rows'] as $row) {
            $this->masaCatit[$row['item']->id] = $row['recorded'];
        }
    }

    private function transcriptQuery(): Builder
    {
        return TrainingTranscriptItem::query()
            ->select('training_transcript_items.*')
            ->selectSub(
                NurseTrainingTranscript::query()
                    ->select('recorded_duration')
                    ->whereColumn('training_transcript_item_id', 'training_transcript_items.id')
                    ->where('nurse_id', $this->nurseId)
                    ->limit(1),
                'recorded_duration',
            );
    }
}
