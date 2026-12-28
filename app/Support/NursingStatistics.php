<?php

namespace App\Support;

use App\Models\Facility;
use App\Models\Grade;
use App\Models\Nurse;
use App\Models\NurseProfessionalQualification;
use App\Models\QualificationLevel;
use App\Models\Race;
use App\Models\Specialization;
use App\Models\State;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Live nursing statistics in the layout of the KKM BKJ-BOR-AHK returns, computed from active nurses in the user's scope.
 */
class NursingStatistics
{
    /**
     * Staff categories used across the returns, keyed by service scheme code.
     *
     * @var array<string, string>
     */
    public const CATEGORY_BY_SCHEME = [
        'JURURAWAT' => 'jururawat',
        'JURURAWAT_KONTRAK' => 'jururawat',
        'JURURAWAT_MASYARAKAT' => 'jm',
        'PENOLONG_JURURAWAT' => 'pj_bidan',
        'BIDAN_TERLATIH' => 'pj_bidan',
    ];

    /**
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'jururawat' => 'Jururawat',
        'jm' => 'Jururawat Masyarakat',
        'pj_bidan' => 'Penolong Jururawat & Bidan',
        'lain' => 'Lain-lain / tiada gred',
    ];

    /**
     * @var array<string, string>
     */
    public const RACE_COLUMNS = ['M' => 'Melayu', 'C' => 'Cina', 'I' => 'India', 'LL' => 'Lain-lain'];

    /**
     * Age bands of BKJ-BOR-AHK 5, inclusive.
     *
     * @var array<string, array{int, int}>
     */
    public const AGE_BANDS = [
        '20 - 25' => [20, 25],
        '26 - 30' => [26, 30],
        '31 - 35' => [31, 35],
        '36 - 40' => [36, 40],
        '41 - 45' => [41, 45],
        '46 - 50' => [46, 50],
        '51 - 55' => [51, 55],
        '56 - 60' => [56, 60],
    ];

    /**
     * @var array<string, string>
     */
    public const DEGREE_LEVELS = ['SARJANA_MUDA' => 'Ijazah Sarjana Muda', 'SARJANA' => 'Sarjana', 'PHD' => 'PhD'];

    /**
     * Schemes reported in BKJ-BOR-AHK 5 (AHK 7 and AHK 13 cover registered nurses only).
     *
     * @var list<string>
     */
    public const AHK5_SCHEMES = ['JURURAWAT', 'JURURAWAT_KONTRAK', 'JURURAWAT_MASYARAKAT', 'PENOLONG_JURURAWAT', 'BIDAN_TERLATIH'];

    /**
     * @var list<string>
     */
    public const REGISTERED_NURSE_SCHEMES = ['JURURAWAT'];

    /**
     * @var Collection<int, object{id: int, grade_id: int|null, facility_id: int|null, gender: string|null, race_id: int|null, date_of_birth: string|null}>|null
     */
    private ?Collection $activeNurses = null;

    /**
     * Staff category of each grade ID.
     *
     * @var array<int, string>|null
     */
    private ?array $categoryByGrade = null;

    public function __construct(
        private ?User $user,
        private ?int $stateId = null,
        private ?string $sector = null,
        private ?int $facilityId = null,
    ) {}

    /**
     * Active KKM nurses within the user's scope and the chosen filters.
     */
    public function nurses(): Builder
    {
        $query = RegionFacilities::withoutNonKkm(AccessScope::nurses(Nurse::query(), $this->user), 'facility_id')
            ->where('current_status', 'aktif');

        if ($this->stateId) {
            $query->whereIn('facility_id', Facility::query()->select('id')->where('state_id', $this->stateId));
        }

        if ($this->sector) {
            $query->whereIn('facility_id', Facility::query()->select('id')->where('sector', $this->sector));
        }

        if ($this->facilityId) {
            $query->whereIn('facility_id', Facility::selfAndDescendantIds($this->facilityId));
        }

        return $query;
    }

    /**
     * @return array{total: int, categories: array<string, int>, female: int, male: int, post_basic: int, degree: int}
     */
    public function summary(): array
    {
        $nurses = $this->activeNurses();
        $categories = array_fill_keys(array_keys(self::CATEGORIES), 0);

        foreach ($nurses as $nurse) {
            $categories[$this->categoryOf($nurse->grade_id)]++;
        }

        return [
            'total' => $nurses->count(),
            'categories' => $categories,
            'female' => $nurses->where('gender', 'Perempuan')->count(),
            'male' => $nurses->where('gender', 'Lelaki')->count(),
            'post_basic' => count($this->nurseIdsWithLevel(['POS_BASIK'])),
            'degree' => count($this->nurseIdsWithLevel(array_keys(self::DEGREE_LEVELS))),
        ];
    }

    /**
     * Totals per state (national view) or per facility (state and facility views).
     *
     * @return array{by: string, rows: list<array{label: string, total: int, jururawat: int, jm: int, pj_bidan: int, post_basic: int, degree: int}>}
     */
    public function breakdown(): array
    {
        $byState = ! $this->stateId && ! $this->facilityId && $this->user?->regionLevel() === 'kebangsaan';
        $facilities = Facility::query()->get(['id', 'name', 'state_id'])->keyBy('id');
        $stateNames = State::query()->pluck('name', 'id');
        $postBasic = array_flip($this->nurseIdsWithLevel(['POS_BASIK']));
        $degree = array_flip($this->nurseIdsWithLevel(array_keys(self::DEGREE_LEVELS)));
        $rows = [];

        foreach ($this->activeNurses() as $nurse) {
            $facility = $facilities->get($nurse->facility_id);
            $label = $byState
                ? ($stateNames[$facility?->state_id] ?? 'Tiada negeri')
                : ($facility?->name ?? 'Tiada fasiliti');

            $rows[$label] ??= ['label' => $label, 'total' => 0, 'jururawat' => 0, 'jm' => 0, 'pj_bidan' => 0, 'post_basic' => 0, 'degree' => 0];
            $rows[$label]['total']++;

            $category = $this->categoryOf($nurse->grade_id);

            if ($category !== 'lain') {
                $rows[$label][$category]++;
            }

            $rows[$label]['post_basic'] += isset($postBasic[$nurse->id]) ? 1 : 0;
            $rows[$label]['degree'] += isset($degree[$nurse->id]) ? 1 : 0;
        }

        ksort($rows);

        return ['by' => $byState ? 'Negeri' : 'Fasiliti', 'rows' => array_values($rows)];
    }

    /**
     * BKJ-BOR-AHK 5: filled posts per grade by gender and race, and by gender and age band.
     *
     * @return array{groups: list<array{label: string, rows: list<array{label: string, cells: array<string, int>}>, total: array<string, int>}>, total: array<string, int>, unclassified: array{gender: int, race: int, age: int}}
     */
    public function ahk5(): array
    {
        $raceColumns = $this->raceColumnByRaceId();
        $emptyCells = $this->ahk5EmptyCells();
        $cellsByGrade = [];
        $unclassified = ['gender' => 0, 'race' => 0, 'age' => 0];

        foreach ($this->activeNurses() as $nurse) {
            if (! $nurse->grade_id) {
                continue;
            }

            $cells = $cellsByGrade[$nurse->grade_id] ?? $emptyCells;
            $cells['isian']++;
            $gender = match ($nurse->gender) {
                'Perempuan' => 'P',
                'Lelaki' => 'L',
                default => null,
            };

            if ($gender === null) {
                $unclassified['gender']++;
                $cellsByGrade[$nurse->grade_id] = $cells;

                continue;
            }

            $race = $raceColumns[$nurse->race_id] ?? null;

            if ($race === null) {
                $unclassified['race']++;
            } else {
                $cells["{$gender}_{$race}"]++;
                $cells["{$gender}_bangsa"]++;
            }

            $band = $this->ageBand($nurse->date_of_birth);

            if ($band === null) {
                $unclassified['age']++;
            } else {
                $cells["{$gender}_{$band}"]++;
                $cells["{$gender}_umur"]++;
            }

            $cellsByGrade[$nurse->grade_id] = $cells;
        }

        return [
            ...$this->groupByScheme(self::AHK5_SCHEMES, $cellsByGrade, $emptyCells),
            'unclassified' => $unclassified,
        ];
    }

    /**
     * Column keys of {@see ahk5()} cells in display order.
     *
     * @return list<string>
     */
    public function ahk5Columns(): array
    {
        return array_keys($this->ahk5EmptyCells());
    }

    /**
     * BKJ-BOR-AHK 7: registered nurses holding each post-basic specialisation, per grade.
     *
     * @return array{specializations: array<int, string>, groups: list<array{label: string, rows: list<array{label: string, cells: array<string, int>}>, total: array<string, int>}>, total: array<string, int>, unmatched: int}
     */
    public function ahk7(): array
    {
        $specializations = Specialization::query()->where('is_active', true)->orderBy('id')->pluck('name', 'id')->all();
        $specializationIdByName = [];

        foreach ($specializations as $id => $name) {
            $specializationIdByName[$this->normalise($name)] = $id;
        }

        $emptyCells = ['isian' => 0];

        foreach (array_keys($specializations) as $id) {
            $emptyCells["s{$id}"] = 0;
        }

        $cellsByGrade = [];
        $gradeByNurse = [];

        foreach ($this->activeNurses() as $nurse) {
            if (! $nurse->grade_id) {
                continue;
            }

            $gradeByNurse[$nurse->id] = $nurse->grade_id;
            $cellsByGrade[$nurse->grade_id] ??= $emptyCells;
            $cellsByGrade[$nurse->grade_id]['isian']++;
        }

        $counted = [];
        $unmatched = 0;

        foreach ($this->qualificationsWithLevel(['POS_BASIK']) as $qualification) {
            $gradeId = $gradeByNurse[$qualification->nurse_id] ?? null;

            if (! $gradeId) {
                continue;
            }

            $specializationId = $qualification->specialization_id && isset($specializations[$qualification->specialization_id])
                ? $qualification->specialization_id
                : ($specializationIdByName[$this->normalise((string) $qualification->field)] ?? null);

            if (! $specializationId) {
                $unmatched++;

                continue;
            }

            if (isset($counted[$qualification->nurse_id][$specializationId])) {
                continue;
            }

            $counted[$qualification->nurse_id][$specializationId] = true;
            $cellsByGrade[$gradeId]["s{$specializationId}"]++;
        }

        return [
            'specializations' => $specializations,
            ...$this->groupByScheme(self::REGISTERED_NURSE_SCHEMES, $cellsByGrade, $emptyCells),
            'unmatched' => $unmatched,
        ];
    }

    /**
     * BKJ-BOR-AHK 13: registered nurses with a degree, master's or PhD, per grade and sector.
     *
     * @return array{groups: list<array{label: string, rows: list<array{label: string, cells: array<string, int>}>, total: array<string, int>}>, total: array<string, int>}
     */
    public function ahk13(): array
    {
        $sectorByFacility = Facility::query()->pluck('sector', 'id');
        $emptyCells = [];

        foreach (array_keys(self::DEGREE_LEVELS) as $level) {
            foreach (array_keys(Facility::SECTORS) as $sector) {
                $emptyCells["{$level}_{$sector}"] = 0;
            }

            $emptyCells["{$level}_jumlah"] = 0;
        }

        $nurseInfo = [];

        foreach ($this->activeNurses() as $nurse) {
            if ($nurse->grade_id) {
                $nurseInfo[$nurse->id] = [$nurse->grade_id, $sectorByFacility[$nurse->facility_id] ?? null];
            }
        }

        $cellsByGrade = [];
        $counted = [];

        foreach ($this->qualificationsWithLevel(array_keys(self::DEGREE_LEVELS)) as $qualification) {
            [$gradeId, $sector] = $nurseInfo[$qualification->nurse_id] ?? [null, null];

            if (! $gradeId || isset($counted[$qualification->nurse_id][$qualification->level_code])) {
                continue;
            }

            $counted[$qualification->nurse_id][$qualification->level_code] = true;
            $cellsByGrade[$gradeId] ??= $emptyCells;
            $cellsByGrade[$gradeId]["{$qualification->level_code}_jumlah"]++;

            if ($sector !== null) {
                $cellsByGrade[$gradeId]["{$qualification->level_code}_{$sector}"]++;
            }
        }

        return $this->groupByScheme(self::REGISTERED_NURSE_SCHEMES, $cellsByGrade, $emptyCells);
    }

    /**
     * Active nurses in scope who hold a post-basic certificate or a degree.
     */
    public function ahk6Query(): Builder
    {
        return $this->nurses()->whereHas(
            'professionalQualifications',
            fn (Builder $qualification): Builder => $qualification->whereIn('qualification_level_id', $this->ahk6LevelIds()),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function ahk6Relations(): array
    {
        $levelIds = $this->ahk6LevelIds();

        return [
            'grade',
            'facility',
            'professionalQualifications' => fn (HasMany $qualification): HasMany => $qualification
                ->whereIn('qualification_level_id', $levelIds)
                ->with(['qualificationLevel', 'specialization'])
                ->orderBy('qualified_at'),
        ];
    }

    /**
     * @return array{name: string, ic: string, grade: string, facility: string, post_basics: list<string>, degrees: array<string, string|null>}
     */
    public function ahk6Row(Nurse $nurse): array
    {
        $degrees = array_fill_keys(array_keys(self::DEGREE_LEVELS), null);
        $postBasics = [];

        foreach ($nurse->professionalQualifications as $qualification) {
            $code = $qualification->qualificationLevel?->code;
            $description = trim(($qualification->specialization?->name ?: $qualification->field ?: $qualification->name)
                .($qualification->qualified_at ? ' ('.$qualification->qualified_at->format('d.m.Y').')' : ''));

            if ($code === 'POS_BASIK') {
                $postBasics[] = $description;
            } elseif ($code !== null && array_key_exists($code, $degrees)) {
                $degrees[$code] ??= $description;
            }
        }

        return [
            'name' => $nurse->name,
            'ic' => AccessScope::maskIc($nurse->ic_no, $this->user, $nurse),
            'grade' => $nurse->grade?->name ?? '-',
            'facility' => $nurse->facility?->name ?? '-',
            'post_basics' => $postBasics,
            'degrees' => $degrees,
        ];
    }

    /**
     * BKJ-BOR-AHK 6: nurses holding a post-basic certificate or a degree, with their qualifications.
     *
     * @return array{total: int, rows: list<array{name: string, ic: string, grade: string, facility: string, post_basics: list<string>, degrees: array<string, string|null>}>}
     */
    public function ahk6(int $limit): array
    {
        $query = $this->ahk6Query();
        $total = (clone $query)->count();

        $nurses = $query
            ->with($this->ahk6Relations())
            ->orderBy('name')
            ->limit($limit)
            ->get();

        return [
            'total' => $total,
            'rows' => $nurses->map(fn (Nurse $nurse): array => $this->ahk6Row($nurse))->all(),
        ];
    }

    /**
     * @return Collection<int, int>
     */
    private function ahk6LevelIds(): Collection
    {
        return QualificationLevel::query()
            ->whereIn('code', ['POS_BASIK', ...array_keys(self::DEGREE_LEVELS)])
            ->pluck('id');
    }

    /**
     * @return Collection<int, object>
     */
    private function activeNurses(): Collection
    {
        return $this->activeNurses ??= $this->nurses()
            ->toBase()
            ->get(['nurses.id', 'grade_id', 'facility_id', 'gender', 'race_id', 'date_of_birth']);
    }

    /**
     * @param  list<string>  $levelCodes
     * @return Collection<int, object{nurse_id: int, specialization_id: int|null, field: string|null, level_code: string}>
     */
    private function qualificationsWithLevel(array $levelCodes): Collection
    {
        return NurseProfessionalQualification::query()
            ->join('qualification_levels', 'qualification_levels.id', '=', 'nurse_professional_qualifications.qualification_level_id')
            ->whereIn('qualification_levels.code', $levelCodes)
            ->whereIn('nurse_professional_qualifications.nurse_id', $this->nurses()->select('nurses.id'))
            ->toBase()
            ->get([
                'nurse_professional_qualifications.nurse_id',
                'nurse_professional_qualifications.specialization_id',
                'nurse_professional_qualifications.field',
                'qualification_levels.code as level_code',
            ]);
    }

    /**
     * @param  list<string>  $levelCodes
     * @return list<int>
     */
    private function nurseIdsWithLevel(array $levelCodes): array
    {
        return $this->qualificationsWithLevel($levelCodes)
            ->pluck('nurse_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Rows for every grade of the given schemes in catalogue order, grouped by scheme, with subtotals.
     *
     * @param  list<string>  $schemeCodes
     * @param  array<int, array<string, int>>  $cellsByGrade
     * @param  array<string, int>  $emptyCells
     * @return array{groups: list<array{label: string, rows: list<array{label: string, cells: array<string, int>}>, total: array<string, int>}>, total: array<string, int>}
     */
    public static function groupByScheme(array $schemeCodes, array $cellsByGrade, array $emptyCells): array
    {
        $catalogueOrder = [];

        foreach (NursingGradeCatalog::grades() as $index => $row) {
            $catalogueOrder[$row['scheme'].'|'.$row['code']] = $index;
        }

        $grades = Grade::query()
            ->with('serviceScheme')
            ->whereHas('serviceScheme', fn (Builder $scheme): Builder => $scheme->whereIn('code', $schemeCodes))
            ->get()
            ->sortBy(fn (Grade $grade): int => $catalogueOrder[$grade->serviceScheme->code.'|'.$grade->code] ?? PHP_INT_MAX);

        $groups = [];
        $grandTotal = $emptyCells;

        foreach ($schemeCodes as $schemeCode) {
            $schemeGrades = $grades->filter(fn (Grade $grade): bool => $grade->serviceScheme->code === $schemeCode);

            if ($schemeGrades->isEmpty()) {
                continue;
            }

            $rows = [];
            $groupTotal = $emptyCells;

            foreach ($schemeGrades as $grade) {
                $cells = $cellsByGrade[$grade->id] ?? $emptyCells;
                $rows[] = ['label' => $grade->name, 'cells' => $cells];

                foreach ($cells as $key => $value) {
                    $groupTotal[$key] += $value;
                    $grandTotal[$key] += $value;
                }
            }

            $groups[] = ['label' => $schemeGrades->first()->serviceScheme->name, 'rows' => $rows, 'total' => $groupTotal];
        }

        return ['groups' => $groups, 'total' => $grandTotal];
    }

    /**
     * @return array<string, int>
     */
    private function ahk5EmptyCells(): array
    {
        $cells = ['isian' => 0];

        foreach (['P', 'L'] as $gender) {
            foreach (array_keys(self::RACE_COLUMNS) as $race) {
                $cells["{$gender}_{$race}"] = 0;
            }

            $cells["{$gender}_bangsa"] = 0;
        }

        foreach (['P', 'L'] as $gender) {
            foreach (array_keys(self::AGE_BANDS) as $band) {
                $cells["{$gender}_{$band}"] = 0;
            }

            $cells["{$gender}_umur"] = 0;
        }

        return $cells;
    }

    /**
     * @return array<int, string>
     */
    private function raceColumnByRaceId(): array
    {
        return Race::query()
            ->pluck('code', 'id')
            ->map(fn (string $code): string => match ($code) {
                'MELAYU' => 'M',
                'CINA' => 'C',
                'INDIA' => 'I',
                default => 'LL',
            })
            ->all();
    }

    private function ageBand(?string $dateOfBirth): ?string
    {
        if (! $dateOfBirth) {
            return null;
        }

        $age = now()->diffInYears($dateOfBirth, absolute: true);

        foreach (self::AGE_BANDS as $band => [$from, $to]) {
            if ($age >= $from && $age < $to + 1) {
                return $band;
            }
        }

        return null;
    }

    private function categoryOf(?int $gradeId): string
    {
        if (! $gradeId) {
            return 'lain';
        }

        $this->categoryByGrade ??= Grade::query()
            ->with('serviceScheme')
            ->get()
            ->mapWithKeys(fn (Grade $grade): array => [$grade->id => self::CATEGORY_BY_SCHEME[$grade->serviceScheme?->code] ?? 'lain'])
            ->all();

        return $this->categoryByGrade[$gradeId] ?? 'lain';
    }

    private function normalise(string $value): string
    {
        return Str::of($value)->lower()->replaceMatches('/[^a-z0-9]+/', '')->toString();
    }
}
