<?php

namespace App\Livewire\Statistik;

use App\Models\Facility;
use App\Models\Nurse;
use App\Models\QualificationLevel;
use App\Support\AccessScope;
use App\Support\Labels;
use App\Support\NursingStatistics;
use App\Support\SpmjmMenu;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Ahk6Table extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    #[Locked]
    public ?int $stateId = null;

    #[Locked]
    public ?string $sector = null;

    #[Locked]
    public ?int $facilityId = null;

    private ?NursingStatistics $statistics = null;

    public function mount(?int $stateId = null, ?string $sector = null, ?int $facilityId = null): void
    {
        abort_unless(SpmjmMenu::canSeeStaffModules(auth()->user()), 403);

        $user = auth()->user();

        if ($user && $user->regionLevel() !== 'kebangsaan') {
            $stateId = $user->state_id;
        }

        $this->stateId = $stateId;
        $this->sector = array_key_exists((string) $sector, Facility::SECTORS) ? $sector : null;
        $this->facilityId = $facilityId;
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->statistics()->ahk6Query()->with($this->statistics()->ahk6Relations()))
            ->columns([
                TextColumn::make('row_index')
                    ->label(Labels::titleCase('Bil.'))
                    ->rowIndex(),
                TextColumn::make('name')
                    ->label(Labels::titleCase('Nama'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->toggleable(),
                TextColumn::make('ic_no')
                    ->label(Labels::titleCase('No. KP'))
                    ->formatStateUsing(fn (?string $state, Nurse $record): string => AccessScope::maskIc($state, auth()->user(), $record))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('grade.name')
                    ->label(Labels::titleCase('Gred'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('facility.name')
                    ->label(Labels::titleCase('Fasiliti'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('post_basics')
                    ->label(Labels::titleCase('Pos Basik (Tarikh Tamat)'))
                    ->state(function (Nurse $record): array {
                        $postBasics = $this->statistics()->ahk6Row($record)['post_basics'];

                        if ($postBasics === []) {
                            return ['-'];
                        }

                        return collect($postBasics)
                            ->values()
                            ->map(fn (string $postBasic, int $index): string => ($index + 1).'. '.$postBasic)
                            ->all();
                    })
                    ->listWithLineBreaks()
                    ->wrap()
                    ->toggleable(),
                ...$this->degreeColumns(),
            ])
            ->filters([
                SelectFilter::make('grade_id')
                    ->label(Labels::titleCase('Gred'))
                    ->relationship('grade', 'name'),
                SelectFilter::make('qualification_level')
                    ->label(Labels::titleCase('Kelayakan'))
                    ->options($this->qualificationFilterOptions())
                    ->query(function (Builder $query, array $data): void {
                        $code = $data['value'] ?? null;

                        if (! filled($code) || ! array_key_exists($code, $this->qualificationFilterOptions())) {
                            return;
                        }

                        $levelId = QualificationLevel::query()->where('code', $code)->value('id');

                        $query->whereHas(
                            'professionalQualifications',
                            fn (Builder $qualification): Builder => $qualification->where('qualification_level_id', $levelId),
                        );
                    }),
            ])
            ->defaultSort('name')
            ->emptyStateHeading('Tiada jururawat aktif dengan kelayakan ini dalam tapisan.');
    }

    #[Unexposed]
    public function render(): View
    {
        return view('livewire.statistik.ahk6-table');
    }

    /**
     * @return list<TextColumn>
     */
    private function degreeColumns(): array
    {
        $columns = [];

        foreach (NursingStatistics::DEGREE_LEVELS as $code => $label) {
            $columns[] = TextColumn::make('degree_'.$code)
                ->label($code === 'PHD' ? 'PhD' : Labels::titleCase($label))
                ->state(fn (Nurse $record): string => $this->statistics()->ahk6Row($record)['degrees'][$code] ?? '-')
                ->placeholder('-')
                ->wrap()
                ->toggleable();
        }

        return $columns;
    }

    /**
     * @return array<string, string>
     */
    private function qualificationFilterOptions(): array
    {
        $options = [
            'POS_BASIK' => Labels::titleCase('Pos Basik'),
        ];

        foreach (NursingStatistics::DEGREE_LEVELS as $code => $label) {
            $options[$code] = $code === 'PHD' ? 'PhD' : Labels::titleCase($label);
        }

        return $options;
    }

    private function statistics(): NursingStatistics
    {
        return $this->statistics ??= new NursingStatistics(
            auth()->user(),
            $this->stateId,
            $this->sector,
            $this->facilityId,
        );
    }
}
