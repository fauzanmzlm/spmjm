<?php

namespace App\Livewire\Statistik;

use App\Models\Facility;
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
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

class RingkasanTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    /**
     * @var list<string>
     */
    private const SORTABLE_COLUMNS = ['label', 'total', 'jururawat', 'jm', 'pj_bidan', 'post_basic', 'degree'];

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
        $by = $this->statistics()->breakdown()['by'];

        return $table
            ->heading('Mengikut '.strtolower($by))
            ->records(fn (?string $search, ?string $sortColumn, ?string $sortDirection, int|string $page, int|string $recordsPerPage): LengthAwarePaginator => $this->breakdownRecords(
                $search,
                $sortColumn,
                $sortDirection,
                $page,
                $recordsPerPage,
            ))
            ->columns([
                TextColumn::make('label')
                    ->label(Labels::titleCase($by))
                    ->weight('bold')
                    ->sortable(),
                $this->countColumn('total', 'Jumlah aktif')->weight('medium'),
                $this->countColumn('jururawat', 'Jururawat'),
                $this->countColumn('jm', 'JM'),
                $this->countColumn('pj_bidan', 'PJ & Bidan'),
                $this->countColumn('post_basic', 'Pos Basik'),
                $this->countColumn('degree', 'Berijazah'),
            ])
            ->searchable()
            ->defaultSort('label')
            ->emptyStateHeading('Tiada jururawat aktif dalam tapisan ini.');
    }

    #[Unexposed]
    public function render(): View
    {
        return view('livewire.statistik.ringkasan-table');
    }

    private function countColumn(string $name, string $label): TextColumn
    {
        return TextColumn::make($name)
            ->label(Labels::titleCase($label))
            ->numeric()
            ->alignEnd()
            ->sortable()
            ->toggleable()
            ->extraAttributes(['class' => 'tabular-nums']);
    }

    private function breakdownRecords(
        ?string $search,
        ?string $sortColumn,
        ?string $sortDirection,
        int|string $page,
        int|string $recordsPerPage,
    ): LengthAwarePaginator {
        $records = collect($this->statistics()->breakdown()['rows'])
            ->mapWithKeys(fn (array $row): array => [$row['label'] => $row]);

        if (filled($search)) {
            $needle = Str::lower($search);
            $records = $records->filter(
                fn (array $row): bool => str_contains(Str::lower($row['label']), $needle),
            );
        }

        $column = in_array($sortColumn, self::SORTABLE_COLUMNS, true) ? $sortColumn : 'label';
        $records = $records->sortBy($column, SORT_REGULAR, $sortDirection === 'desc');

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
