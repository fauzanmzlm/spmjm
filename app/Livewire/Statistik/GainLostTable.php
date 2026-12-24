<?php

namespace App\Livewire\Statistik;

use App\Models\Facility;
use App\Support\AccessScope;
use App\Support\Labels;
use App\Support\SpmjmMenu;
use App\Support\WorkforceMovementStatistics;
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
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

class GainLostTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    /**
     * @var list<string>
     */
    private const SEARCHABLE_COLUMNS = ['name', 'grade', 'movement', 'place'];

    /**
     * @var list<string>
     */
    private const SORTABLE_COLUMNS = ['name', 'grade', 'movement', 'date', 'place'];

    #[Locked]
    public ?int $stateId = null;

    #[Locked]
    public ?string $sector = null;

    #[Locked]
    public ?int $facilityId = null;

    #[Locked]
    public string $month = '';

    private ?WorkforceMovementStatistics $movements = null;

    public function mount(
        ?int $stateId = null,
        ?string $sector = null,
        ?int $facilityId = null,
        string $month = '',
    ): void {
        abort_unless(SpmjmMenu::canSeeStaffModules(auth()->user()), 403);
        abort_unless(AccessScope::canViewWorkforceMovements(auth()->user()), 403);

        $user = auth()->user();

        if ($user && $user->regionLevel() !== 'kebangsaan') {
            $stateId = $user->state_id;
        }

        $this->stateId = $stateId;
        $this->sector = array_key_exists((string) $sector, Facility::SECTORS) ? $sector : null;
        $this->facilityId = $facilityId;
        $this->month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1 ? $month : now()->format('Y-m');
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->records(fn (?string $search, array $filters, ?string $sortColumn, ?string $sortDirection, int|string $page, int|string $recordsPerPage): LengthAwarePaginator => $this->movementRecords(
                $search,
                $filters,
                $sortColumn,
                $sortDirection,
                $page,
                $recordsPerPage,
            ))
            ->columns([
                TextColumn::make('row_index')
                    ->label(Labels::titleCase('Bil.'))
                    ->rowIndex(),
                TextColumn::make('name')
                    ->label(Labels::titleCase('Nama'))
                    ->weight('bold')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('grade')
                    ->label(Labels::titleCase('Jawatan / Gred'))
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('movement')
                    ->label(Labels::titleCase('Pergerakan'))
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('date')
                    ->label(Labels::titleCase('Tarikh'))
                    ->sortable()
                    ->toggleable()
                    ->extraAttributes(['class' => 'tabular-nums']),
                TextColumn::make('place')
                    ->label(Labels::titleCase('Tempat'))
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('movement')
                    ->label(Labels::titleCase('Pergerakan'))
                    ->options(WorkforceMovementStatistics::MOVEMENTS),
            ])
            ->searchable()
            ->defaultSort('date')
            ->emptyStateHeading('Tiada pergerakan anggota pada bulan ini dalam tapisan ini.');
    }

    #[Unexposed]
    public function render(): View
    {
        return view('livewire.statistik.gain-lost-table');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function movementRecords(
        ?string $search,
        array $filters,
        ?string $sortColumn,
        ?string $sortDirection,
        int|string $page,
        int|string $recordsPerPage,
    ): LengthAwarePaginator {
        $records = collect($this->movements()->gainLost()['rows'])
            ->map(function (array $row): array {
                $row['sort_date'] = Carbon::createFromFormat('d.m.Y', $row['date'])->toDateString();

                return $row;
            })
            ->mapWithKeys(fn (array $row, int $index): array => [
                implode('|', [$index, $row['name'], $row['sort_date'], $row['movement'], $row['place']]) => $row,
            ]);

        $movement = $filters['movement']['value'] ?? null;

        if (filled($movement) && array_key_exists($movement, WorkforceMovementStatistics::MOVEMENTS)) {
            $label = WorkforceMovementStatistics::MOVEMENTS[$movement];
            $records = $records->filter(fn (array $row): bool => $row['movement'] === $label);
        }

        if (filled($search)) {
            $needle = Str::lower($search);
            $records = $records->filter(function (array $row) use ($needle): bool {
                foreach (self::SEARCHABLE_COLUMNS as $column) {
                    if (str_contains(Str::lower((string) $row[$column]), $needle)) {
                        return true;
                    }
                }

                return false;
            });
        }

        $column = in_array($sortColumn, self::SORTABLE_COLUMNS, true) ? $sortColumn : 'date';
        $sortKey = $column === 'date' ? 'sort_date' : $column;
        $records = $records
            ->sortBy('name')
            ->sortBy($sortKey, SORT_REGULAR, $sortDirection === 'desc');

        return $this->paginateRecords($records, $page, $recordsPerPage);
    }

    /**
     * @param  Collection<string, array<string, mixed>>  $records
     */
    private function paginateRecords(Collection $records, int|string $page, int|string $recordsPerPage): LengthAwarePaginator
    {
        $page = max(1, (int) $page);
        $total = $records->count();
        $perPage = is_numeric($recordsPerPage) ? max(1, (int) $recordsPerPage) : max($total, 1);

        return new LengthAwarePaginator(
            $records->forPage($page, $perPage),
            $total,
            $perPage,
            $page,
        );
    }

    private function movements(): WorkforceMovementStatistics
    {
        return $this->movements ??= new WorkforceMovementStatistics(
            auth()->user(),
            $this->month,
            $this->stateId,
            $this->sector,
            $this->facilityId,
        );
    }
}
