<?php

namespace App\Support;

use App\Models\EstablishmentLine;
use App\Models\Facility;
use App\Models\Nurse;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;

/**
 * Warrant posts (jawatan), filled posts (isi) and vacancies (kosong) in the layout of BKJ-BOR-AHK 2, 3 and 4.
 *
 * Posts come from the facilities' establishments; filled posts are active nurses whose grade fills the post line.
 */
class EstablishmentStatistics
{
    /**
     * Grades counted in BKJ-BOR-AHK 4 (U41/U42 posts), keyed by grade code of the JURURAWAT scheme.
     *
     * @var array<string, string>
     */
    public const AHK4_GRADES = [
        'U10-FLEKSI' => 'U10 Fleksi',
        'U9-U42' => 'U9 (U42)',
        'U9-POST' => 'U9 Post-Reg',
        'U9-PRE' => 'U9 Pre-Reg',
        'U9-KONTRAK-INTERIM' => 'Kontrak Interim',
    ];

    /**
     * Groups of facilities reported in BKJ-BOR-AHK 3 and 4.
     *
     * @var array<string, string>
     */
    public const UNIT_GROUPS = [
        'hospital' => 'Hospital, JKN & Institusi',
        'pkd' => 'Pejabat Kesihatan Daerah (termasuk klinik)',
    ];

    /**
     * Facilities in scope, keyed by ID.
     *
     * @var EloquentCollection<int, Facility>|null
     */
    private ?EloquentCollection $facilities = null;

    /**
     * @var EloquentCollection<int, EstablishmentLine>|null
     */
    private ?EloquentCollection $lines = null;

    /**
     * Posts per facility and line: [facility_id][line_id] => posts.
     *
     * @var array<int, array<int, int>>|null
     */
    private ?array $posts = null;

    /**
     * Filled posts per facility (0 when the nurse has no facility) and grade: [facility_id][grade_id] => count.
     *
     * @var array<int, array<int, int>>|null
     */
    private ?array $filled = null;

    /**
     * @var array<int, int>|null
     */
    private ?array $lineByGrade = null;

    public function __construct(
        private ?User $user,
        private ?int $stateId = null,
        private ?string $sector = null,
        private ?int $facilityId = null,
    ) {}

    /**
     * Whether the user may see warrant posts: HR, auditors and admins (JKN/KKM level), not ward matrons.
     */
    public static function canView(?User $user): bool
    {
        return $user?->isRole('hr', 'auditor', 'admin') ?? false;
    }

    /**
     * Facilities within the user's region and the chosen filters.
     */
    public function facilityQuery(): Builder
    {
        $query = Facility::query();

        if (! self::canView($this->user)) {
            return $query->whereRaw('1 = 0');
        }

        match ($this->user->regionLevel()) {
            'fasiliti' => $query->whereKey(Facility::selfAndDescendantIds((int) $this->user->facility_id)),
            'negeri' => $query->where('state_id', $this->user->state_id),
            default => null,
        };

        return $query
            ->when($this->stateId, fn (Builder $facility): Builder => $facility->where('state_id', $this->stateId))
            ->when($this->sector, fn (Builder $facility): Builder => $facility->where('sector', $this->sector))
            ->when($this->facilityId, fn (Builder $facility): Builder => $facility->whereKey(Facility::selfAndDescendantIds($this->facilityId)));
    }

    /**
     * @return array{posts: int, filled: int, vacant: int, over: int, facilities_with_posts: int, unmapped: int}
     */
    public function summary(): array
    {
        $posts = 0;
        $filled = 0;
        $vacant = 0;
        $over = 0;

        foreach ($this->lineTotalsByFacility() as $lines) {
            foreach ($lines as $totals) {
                $posts += $totals['J'];
                $filled += $totals['I'];
                $vacant += max($totals['J'] - $totals['I'], 0);
                $over += max($totals['I'] - $totals['J'], 0);
            }
        }

        return [
            'posts' => $posts,
            'filled' => $filled,
            'vacant' => $vacant,
            'over' => $over,
            'facilities_with_posts' => count(array_filter($this->posts(), fn (array $lines): bool => array_sum($lines) > 0)),
            'unmapped' => $this->unmappedCount(),
        ];
    }

    /**
     * BKJ-BOR-AHK 2: posts, filled posts and vacancies per post line and facility sector, with the grades filling each line.
     *
     * @return array{groups: list<array{label: string, rows: list<array{label: string, indent: bool, cells: array<string, int|null>}>, total: array<string, int>}>, total: array<string, int>, unmapped: int}
     */
    public function ahk2(): array
    {
        $sectors = [...array_keys(Facility::SECTORS), 'jumlah'];
        $emptyCells = [];

        foreach (['J', 'I', 'K'] as $measure) {
            foreach ($sectors as $sector) {
                $emptyCells["{$measure}_{$sector}"] = 0;
            }
        }

        $filledByGrade = [];

        foreach ($this->filled() as $facilityId => $grades) {
            $sector = $this->facilities()->get($facilityId)?->sector;

            foreach ($grades as $gradeId => $count) {
                $filledByGrade[$gradeId]['jumlah'] = ($filledByGrade[$gradeId]['jumlah'] ?? 0) + $count;

                if ($sector) {
                    $filledByGrade[$gradeId][$sector] = ($filledByGrade[$gradeId][$sector] ?? 0) + $count;
                }
            }
        }

        $postsByLine = [];

        foreach ($this->posts() as $facilityId => $lines) {
            $sector = $this->facilities()->get($facilityId)?->sector;

            foreach ($lines as $lineId => $posts) {
                $postsByLine[$lineId]['jumlah'] = ($postsByLine[$lineId]['jumlah'] ?? 0) + $posts;

                if ($sector) {
                    $postsByLine[$lineId][$sector] = ($postsByLine[$lineId][$sector] ?? 0) + $posts;
                }
            }
        }

        $groups = [];
        $grandTotal = $emptyCells;

        foreach (array_keys(EstablishmentLine::CATEGORIES) as $category) {
            $lines = $this->lines()->where('category', $category);

            if ($lines->isEmpty()) {
                continue;
            }

            $rows = [];
            $groupTotal = $emptyCells;

            foreach ($lines as $line) {
                $cells = $emptyCells;
                $gradeRows = [];

                foreach ($line->grades as $grade) {
                    $gradeCells = array_map(fn (): ?int => null, $emptyCells);

                    foreach ($sectors as $sector) {
                        $count = $filledByGrade[$grade->id][$sector] ?? 0;
                        $gradeCells["I_{$sector}"] = $count;
                        $cells["I_{$sector}"] += $count;
                    }

                    $gradeRows[] = ['label' => $grade->name, 'indent' => true, 'cells' => $gradeCells];
                }

                foreach ($sectors as $sector) {
                    $cells["J_{$sector}"] = $postsByLine[$line->id][$sector] ?? 0;
                    $cells["K_{$sector}"] = $cells["J_{$sector}"] - $cells["I_{$sector}"];
                }

                $rows[] = ['label' => $line->name, 'indent' => false, 'cells' => $cells];

                if (count($gradeRows) > 1) {
                    array_push($rows, ...$gradeRows);
                }

                foreach ($cells as $key => $value) {
                    $groupTotal[$key] += $value;
                    $grandTotal[$key] += $value;
                }
            }

            $groups[] = [
                'label' => EstablishmentLine::CATEGORIES[$category],
                'rows' => $rows,
                'total' => $groupTotal,
            ];
        }

        return ['groups' => $groups, 'total' => $grandTotal, 'unmapped' => $this->unmappedCount()];
    }

    /**
     * BKJ-BOR-AHK 3: posts, filled posts and vacancies per facility and staff category; clinics roll up into their PKD.
     *
     * @return array{groups: list<array{label: string, rows: list<array{label: string, indent: bool, cells: array<string, int>}>, total: array<string, int>}>, total: array<string, int>, unmapped: int}
     */
    public function ahk3(): array
    {
        $categories = [...array_keys(EstablishmentLine::CATEGORIES), 'jumlah'];
        $emptyCells = [];

        foreach ($categories as $category) {
            foreach (['J', 'I', 'K'] as $measure) {
                $emptyCells["{$category}_{$measure}"] = 0;
            }
        }

        $categoryByLine = $this->lines()->pluck('category', 'id')->all();

        return [
            ...$this->groupByUnit($emptyCells, function (array &$cells, int $lineId, array $totals) use ($categoryByLine): void {
                $category = $categoryByLine[$lineId] ?? 'lain';

                foreach (['J', 'I'] as $measure) {
                    $cells["{$category}_{$measure}"] += $totals[$measure];
                    $cells["jumlah_{$measure}"] += $totals[$measure];
                }
            }, function (array &$cells) use ($categories): void {
                foreach ($categories as $category) {
                    $cells["{$category}_K"] = $cells["{$category}_J"] - $cells["{$category}_I"];
                }
            }),
            'unmapped' => $this->unmappedCount(),
        ];
    }

    /**
     * BKJ-BOR-AHK 4: U41/U42 posts per facility, filled by U10 Fleksi, U9 (U42), U9 Post-Reg, U9 Pre-Reg and contract interim nurses.
     *
     * @return array{groups: list<array{label: string, rows: list<array{label: string, indent: bool, cells: array<string, int>}>, total: array<string, int>}>, total: array<string, int>}
     */
    public function ahk4(): array
    {
        $lineIds = $this->lines()->whereIn('code', ['U41', 'U42'])->pluck('id', 'code')->all();
        $gradeKeyById = DB::table('grades')
            ->join('service_schemes', 'service_schemes.id', '=', 'grades.service_scheme_id')
            ->where('service_schemes.code', 'JURURAWAT')
            ->whereIn('grades.code', array_keys(self::AHK4_GRADES))
            ->pluck('grades.code', 'grades.id')
            ->all();

        $emptyCells = ['J_U42' => 0, 'J_U41' => 0, 'J_jumlah' => 0];

        foreach (array_keys(self::AHK4_GRADES) as $gradeCode) {
            $emptyCells["I_{$gradeCode}"] = 0;
        }

        $emptyCells += ['I_jumlah' => 0, 'K_U42' => 0, 'K_U41' => 0, 'K_jumlah' => 0];

        return $this->groupByUnit($emptyCells, function (array &$cells, int $lineId, array $totals, array $gradeCounts) use ($lineIds, $gradeKeyById): void {
            $code = array_search($lineId, $lineIds, true);

            if ($code === false) {
                return;
            }

            $cells["J_{$code}"] += $totals['J'];
            $cells['J_jumlah'] += $totals['J'];

            foreach ($gradeCounts as $gradeId => $count) {
                if (isset($gradeKeyById[$gradeId])) {
                    $cells["I_{$gradeKeyById[$gradeId]}"] += $count;
                    $cells['I_jumlah'] += $count;
                }
            }
        }, function (array &$cells): void {
            $cells['K_U42'] = $cells['J_U42'] - $cells['I_U9-U42'];
            $cells['K_U41'] = $cells['J_U41'] - ($cells['I_U10-FLEKSI'] + $cells['I_U9-POST'] + $cells['I_U9-PRE'] + $cells['I_U9-KONTRAK-INTERIM']);
            $cells['K_jumlah'] = $cells['K_U42'] + $cells['K_U41'];
        });
    }

    /**
     * Posts and filled posts of every line at one facility together with its sub-facilities.
     *
     * @return array<int, array{own: int, sub: int, filled: int}>
     */
    public static function forFacility(Facility $facility, ?User $user): array
    {
        $facilityIds = Facility::selfAndDescendantIds($facility->id);
        $posts = DB::table('establishments')
            ->whereIn('facility_id', $facilityIds)
            ->get(['facility_id', 'establishment_line_id', 'posts']);
        $lineByGrade = DB::table('establishment_line_grade')->pluck('establishment_line_id', 'grade_id')->all();
        $filled = AccessScope::nurses(Nurse::query(), $user)
            ->where('current_status', 'aktif')
            ->whereIn('facility_id', $facilityIds)
            ->whereNotNull('grade_id')
            ->toBase()
            ->selectRaw('grade_id, count(*) as aggregate')
            ->groupBy('grade_id')
            ->pluck('aggregate', 'grade_id');

        $rows = [];

        foreach ($posts as $post) {
            $row = $rows[$post->establishment_line_id] ?? ['own' => 0, 'sub' => 0, 'filled' => 0];
            $row[(int) $post->facility_id === $facility->id ? 'own' : 'sub'] += (int) $post->posts;
            $rows[$post->establishment_line_id] = $row;
        }

        foreach ($filled as $gradeId => $count) {
            $lineId = $lineByGrade[$gradeId] ?? null;

            if ($lineId) {
                $rows[$lineId] ??= ['own' => 0, 'sub' => 0, 'filled' => 0];
                $rows[$lineId]['filled'] += (int) $count;
            }
        }

        return $rows;
    }

    /**
     * Rows of reporting units (a facility with its sub-facilities rolled up, below the JKN), grouped as hospitals or PKDs.
     *
     * @param  array<string, int>  $emptyCells
     * @param  callable(array<string, int>&, int, array{J: int, I: int}, array<int, int>): void  $addLine
     * @param  callable(array<string, int>&): void  $finish
     * @return array{groups: list<array{label: string, rows: list<array{label: string, indent: bool, cells: array<string, int>}>, total: array<string, int>}>, total: array<string, int>}
     */
    private function groupByUnit(array $emptyCells, callable $addLine, callable $finish): array
    {
        $cellsByUnit = [];
        $filledByFacilityAndLine = [];

        foreach ($this->filled() as $facilityId => $grades) {
            foreach ($grades as $gradeId => $count) {
                $lineId = $this->lineByGrade()[$gradeId] ?? null;

                if ($lineId) {
                    $filledByFacilityAndLine[$facilityId][$lineId][$gradeId] = $count;
                }
            }
        }

        foreach ($this->lineTotalsByFacility() as $facilityId => $lines) {
            if (! $this->facilities()->has($facilityId)) {
                continue;
            }

            $unitId = $this->unitOf($facilityId);
            $cellsByUnit[$unitId] ??= $emptyCells;

            foreach ($lines as $lineId => $totals) {
                $addLine($cellsByUnit[$unitId], $lineId, $totals, $filledByFacilityAndLine[$facilityId][$lineId] ?? []);
            }
        }

        $groups = [];
        $grandTotal = $emptyCells;

        foreach (self::UNIT_GROUPS as $groupKey => $groupLabel) {
            $rows = [];
            $groupTotal = $emptyCells;

            $units = collect($cellsByUnit)
                ->filter(fn (array $cells, int $unitId): bool => ($this->facilities()->get($unitId)?->type === 'pkd' ? 'pkd' : 'hospital') === $groupKey
                    && array_filter($cells) !== [])
                ->sortBy(fn (array $cells, int $unitId): string => $this->facilities()->get($unitId)?->name ?? '');

            foreach ($units as $unitId => $cells) {
                $finish($cells);
                $rows[] = ['label' => $this->facilities()->get($unitId)->name, 'indent' => false, 'cells' => $cells];

                foreach ($cells as $key => $value) {
                    $groupTotal[$key] += $value;
                }
            }

            if ($rows === []) {
                continue;
            }

            $finish($groupTotal);

            foreach ($groupTotal as $key => $value) {
                $grandTotal[$key] += $value;
            }

            $groups[] = ['label' => $groupLabel, 'rows' => $rows, 'total' => $groupTotal];
        }

        $finish($grandTotal);

        return ['groups' => $groups, 'total' => $grandTotal];
    }

    /**
     * Posts (J) and filled posts (I) per facility in scope and post line.
     *
     * @return array<int, array<int, array{J: int, I: int}>>
     */
    private function lineTotalsByFacility(): array
    {
        $totals = [];

        foreach ($this->posts() as $facilityId => $lines) {
            foreach ($lines as $lineId => $posts) {
                $totals[$facilityId][$lineId]['J'] = $posts;
                $totals[$facilityId][$lineId]['I'] ??= 0;
            }
        }

        foreach ($this->filled() as $facilityId => $grades) {
            if (! $this->facilities()->has($facilityId)) {
                continue;
            }

            foreach ($grades as $gradeId => $count) {
                $lineId = $this->lineByGrade()[$gradeId] ?? null;

                if (! $lineId) {
                    continue;
                }

                $totals[$facilityId][$lineId]['J'] ??= 0;
                $totals[$facilityId][$lineId]['I'] = ($totals[$facilityId][$lineId]['I'] ?? 0) + $count;
            }
        }

        return $totals;
    }

    /**
     * The reporting unit of a facility: its topmost ancestor below the JKN that is in scope.
     */
    private function unitOf(int $facilityId): int
    {
        $unitId = $facilityId;
        $facility = $this->facilities()->get($facilityId);

        while ($facility?->parent_id
            && $this->facilities()->has($facility->parent_id)
            && $this->facilities()->get($facility->parent_id)->type !== 'jkn') {
            $unitId = $facility->parent_id;
            $facility = $this->facilities()->get($unitId);
        }

        return $unitId;
    }

    /**
     * @return EloquentCollection<int, Facility>
     */
    private function facilities(): EloquentCollection
    {
        return $this->facilities ??= $this->facilityQuery()
            ->get(['id', 'code', 'name', 'type', 'sector', 'parent_id', 'state_id'])
            ->keyBy('id');
    }

    /**
     * @return EloquentCollection<int, EstablishmentLine>
     */
    private function lines(): EloquentCollection
    {
        return $this->lines ??= EstablishmentLine::query()
            ->where('is_active', true)
            ->with(['grades' => fn ($grades) => $grades->orderBy('grades.id')])
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * @return array<int, array<int, int>>
     */
    private function posts(): array
    {
        if ($this->posts !== null) {
            return $this->posts;
        }

        $this->posts = [];

        DB::table('establishments')
            ->whereIn('facility_id', $this->facilityQuery()->select('id'))
            ->whereIn('establishment_line_id', $this->lines()->modelKeys())
            ->where('posts', '>', 0)
            ->get(['facility_id', 'establishment_line_id', 'posts'])
            ->each(function (object $row): void {
                $this->posts[(int) $row->facility_id][(int) $row->establishment_line_id] = (int) $row->posts;
            });

        return $this->posts;
    }

    /**
     * @return array<int, array<int, int>>
     */
    private function filled(): array
    {
        if ($this->filled !== null) {
            return $this->filled;
        }

        $this->filled = [];

        if (! self::canView($this->user)) {
            return $this->filled;
        }

        (new NursingStatistics($this->user, $this->stateId, $this->sector, $this->facilityId))
            ->nurses()
            ->whereNotNull('grade_id')
            ->toBase()
            ->selectRaw('facility_id, grade_id, count(*) as aggregate')
            ->groupBy('facility_id', 'grade_id')
            ->get()
            ->each(function (object $row): void {
                $this->filled[(int) $row->facility_id][(int) $row->grade_id] = (int) $row->aggregate;
            });

        return $this->filled;
    }

    /**
     * @return array<int, int>
     */
    private function lineByGrade(): array
    {
        if ($this->lineByGrade !== null) {
            return $this->lineByGrade;
        }

        $this->lineByGrade = [];

        foreach ($this->lines() as $line) {
            foreach ($line->grades as $grade) {
                $this->lineByGrade[$grade->id] = $line->id;
            }
        }

        return $this->lineByGrade;
    }

    /**
     * Active nurses in scope whose grade fills no post line, or who have no facility.
     */
    private function unmappedCount(): int
    {
        $count = 0;

        foreach ($this->filled() as $facilityId => $grades) {
            foreach ($grades as $gradeId => $nurses) {
                if (! $this->facilities()->has($facilityId) || ! isset($this->lineByGrade()[$gradeId])) {
                    $count += $nurses;
                }
            }
        }

        return $count;
    }
}
