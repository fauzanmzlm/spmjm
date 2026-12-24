<?php

namespace App\Support;

use App\Models\Facility;
use App\Models\Nurse;
use App\Models\NurseGradeHistory;
use App\Models\NursePlacement;
use App\Models\NurseSeparation;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Staff leaving and joining in one month, in the layout of BKJ-BOR-AHK 1 and the Gain & Lost return.
 */
class WorkforceMovementStatistics
{
    /**
     * Columns of BKJ-BOR-AHK 1: the separation reasons plus deaths from the Meninggal Dunia module.
     *
     * @var array<string, string>
     */
    public const AHK1_REASONS = [
        ...NurseSeparation::REASONS,
        'meninggal_dunia' => 'Meninggal Dunia',
    ];

    /**
     * Movement columns of the Gain & Lost return. Promotions are listed but change no headcount.
     *
     * @var array<string, string>
     */
    public const MOVEMENTS = [
        'naik_pangkat' => 'Jawatan Baru / Naik Pangkat',
        'baru' => 'Baru Lantik',
        'masuk' => 'Bertukar Masuk',
        'berhenti' => 'Berhenti, Meninggal Dll',
        'bersara' => 'Bersara',
        'keluar' => 'Bertukar Keluar',
    ];

    /**
     * Movements that add to the headcount.
     *
     * @var list<string>
     */
    public const GAINS = ['baru', 'masuk'];

    /**
     * Movements that reduce the headcount.
     *
     * @var list<string>
     */
    public const LOSSES = ['berhenti', 'bersara', 'keluar'];

    private RegionFacilities $region;

    private Carbon $monthStart;

    private Carbon $monthEnd;

    public function __construct(
        private ?User $user,
        string $month,
        ?int $stateId = null,
        ?string $sector = null,
        ?int $facilityId = null,
    ) {
        $this->region = new RegionFacilities($user, $stateId, $sector, $facilityId);
        $this->monthStart = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
        $this->monthEnd = $this->monthStart->copy()->endOfMonth();
    }

    /**
     * BKJ-BOR-AHK 1: staff who left the service in the month, per grade and reason.
     *
     * @return array{groups: list<array{label: string, rows: list<array{label: string, cells: array<string, int>}>, total: array<string, int>}>, total: array<string, int>, unclassified: int}
     */
    public function ahk1(): array
    {
        $emptyCells = array_fill_keys([...array_keys(self::AHK1_REASONS), 'jumlah'], 0);
        $cellsByGrade = [];
        $unclassified = 0;

        foreach ($this->leavers() as $leaver) {
            if (! $leaver['grade_id']) {
                $unclassified++;

                continue;
            }

            $cellsByGrade[$leaver['grade_id']] ??= $emptyCells;
            $cellsByGrade[$leaver['grade_id']][$leaver['reason']]++;
            $cellsByGrade[$leaver['grade_id']]['jumlah']++;
        }

        return [
            ...NursingStatistics::groupByScheme(NursingStatistics::AHK5_SCHEMES, $cellsByGrade, $emptyCells),
            'unclassified' => $unclassified,
        ];
    }

    /**
     * BKJ-BOR-AHK 1 name list: everyone who left in the month.
     *
     * @return list<array{name: string, ic: string, age: int|null, race: string, gender: string, grade: string, facility: string, post_basics: list<string>, date: string, reason: string}>
     */
    public function ahk1Rows(): array
    {
        return collect($this->leavers())
            ->sortBy('date')
            ->map(fn (array $leaver): array => [
                'name' => $leaver['nurse']->name,
                'ic' => AccessScope::maskIc($leaver['nurse']->ic_no, $this->user, $leaver['nurse']),
                'age' => $leaver['nurse']->date_of_birth
                    ? (int) $leaver['nurse']->date_of_birth->diffInYears($leaver['date'], absolute: true)
                    : null,
                'race' => $leaver['nurse']->race?->name ?? '-',
                'gender' => $leaver['nurse']->gender ?? '-',
                'grade' => $leaver['grade'] ?? '-',
                'facility' => $leaver['facility'] ?? '-',
                'post_basics' => $leaver['nurse']->professionalQualifications
                    ->filter(fn ($qualification): bool => $qualification->qualificationLevel?->code === 'POS_BASIK')
                    ->map(fn ($qualification): string => (string) ($qualification->specialization?->name ?: $qualification->field ?: $qualification->name))
                    ->values()
                    ->all(),
                'date' => $leaver['date']->format('d.m.Y'),
                'reason' => self::AHK1_REASONS[$leaver['reason']],
            ])
            ->values()
            ->all();
    }

    /**
     * Gain & Lost: every movement in the month, one row per nurse and movement.
     *
     * @return array{rows: list<array{name: string, grade: string, movement: string, date: string, place: string}>, counts: array<string, int>, gains: int, losses: int}
     */
    public function gainLost(): array
    {
        $rows = [];

        foreach ($this->leavers() as $leaver) {
            $movement = in_array($leaver['reason'], NurseSeparation::RETIREMENT_REASONS, true) ? 'bersara' : 'berhenti';
            $rows[] = $this->movementRow($leaver['nurse']->name, $leaver['grade'], $movement, $leaver['date'], $leaver['facility']);
        }

        foreach ($this->gradeChanges() as $change) {
            $rows[] = $this->movementRow($change->nurse->name, $change->toGrade?->name, 'naik_pangkat', $change->effective_on, $change->facility?->name);
        }

        foreach ($this->newAppointments() as $nurse) {
            $rows[] = $this->movementRow($nurse->name, $nurse->grade?->name, 'baru', $nurse->appointed_at, $nurse->facility?->name);
        }

        foreach ($this->transfers() as $transfer) {
            $rows[] = $this->movementRow($transfer['nurse']->name, $transfer['nurse']->grade?->name, $transfer['movement'], $transfer['date'], $transfer['place']);
        }

        usort($rows, fn (array $a, array $b): int => [$a['sort'], $a['name']] <=> [$b['sort'], $b['name']]);

        $counts = array_fill_keys(array_keys(self::MOVEMENTS), 0);

        foreach ($rows as $row) {
            $counts[$row['key']]++;
        }

        return [
            'rows' => array_map(fn (array $row): array => array_diff_key($row, ['sort' => true, 'key' => true]), $rows),
            'counts' => $counts,
            'gains' => array_sum(array_intersect_key($counts, array_flip(self::GAINS))),
            'losses' => array_sum(array_intersect_key($counts, array_flip(self::LOSSES))),
        ];
    }

    /**
     * Separations and deaths in the month within the region.
     *
     * @return list<array{nurse: Nurse, grade_id: int|null, grade: string|null, facility: string|null, date: Carbon, reason: string}>
     */
    private function leavers(): array
    {
        if (! AccessScope::canViewWorkforceMovements($this->user)) {
            return [];
        }

        $nurseRelations = ['race', 'professionalQualifications.qualificationLevel', 'professionalQualifications.specialization'];
        $leavers = [];

        $separations = $this->region->constrain(NurseSeparation::query(), 'nurse_separations.facility_id')
            ->with(['grade', 'facility', ...array_map(fn (string $relation): string => "nurse.{$relation}", $nurseRelations)])
            ->whereBetween('effective_on', [$this->monthStart->toDateString(), $this->monthEnd->toDateString()])
            ->get();

        foreach ($separations as $separation) {
            $leavers[] = [
                'nurse' => $separation->nurse,
                'grade_id' => $separation->grade_id,
                'grade' => $separation->grade?->name,
                'facility' => $separation->facility?->name,
                'date' => $separation->effective_on,
                'reason' => $separation->reason,
            ];
        }

        $deaths = $this->region->constrain(Nurse::query(), 'nurses.facility_id')
            ->with(['grade', 'facility', ...$nurseRelations])
            ->where('current_status', 'meninggal')
            ->whereBetween('died_on', [$this->monthStart->toDateString(), $this->monthEnd->toDateString()])
            ->get();

        foreach ($deaths as $nurse) {
            $leavers[] = [
                'nurse' => $nurse,
                'grade_id' => $nurse->grade_id,
                'grade' => $nurse->grade?->name,
                'facility' => $nurse->facility?->name,
                'date' => $nurse->died_on,
                'reason' => 'meninggal_dunia',
            ];
        }

        return $leavers;
    }

    /**
     * @return Collection<int, NurseGradeHistory>
     */
    private function gradeChanges(): Collection
    {
        if (! AccessScope::canViewWorkforceMovements($this->user)) {
            return new Collection;
        }

        return $this->region->constrain(NurseGradeHistory::query(), 'nurse_grade_histories.facility_id')
            ->with(['nurse', 'toGrade', 'facility'])
            ->whereBetween('effective_on', [$this->monthStart->toDateString(), $this->monthEnd->toDateString()])
            ->get();
    }

    /**
     * @return Collection<int, Nurse>
     */
    private function newAppointments(): Collection
    {
        if (! AccessScope::canViewWorkforceMovements($this->user)) {
            return new Collection;
        }

        return $this->region->constrain(Nurse::query(), 'nurses.facility_id')
            ->with(['grade', 'facility'])
            ->whereBetween('appointed_at', [$this->monthStart->toDateString(), $this->monthEnd->toDateString()])
            ->get();
    }

    /**
     * Placements starting in the month that cross the region boundary: in when the previous placement was outside it,
     * out when the new one is. A nationwide view has no boundary, so it reports no transfers.
     *
     * @return list<array{nurse: Nurse, movement: string, date: Carbon, place: string|null}>
     */
    private function transfers(): array
    {
        if (! AccessScope::canViewWorkforceMovements($this->user) || $this->region->isUnrestricted()) {
            return [];
        }

        $inRegion = $this->region->idSet();
        $facilityNames = Facility::query()->pluck('name', 'id');
        $transfers = [];

        $placements = NursePlacement::query()
            ->with('nurse.grade')
            ->whereBetween('start_date', [$this->monthStart->toDateString(), $this->monthEnd->toDateString()])
            ->get();

        foreach ($placements as $placement) {
            $previous = NursePlacement::query()
                ->where('nurse_id', $placement->nurse_id)
                ->whereKeyNot($placement->id)
                ->where('start_date', '<=', $placement->start_date)
                ->orderByDesc('start_date')
                ->orderByDesc('id')
                ->first();

            if (! $previous || ! $placement->nurse) {
                continue;
            }

            $nowInside = isset($inRegion[$placement->facility_id]);
            $wasInside = isset($inRegion[$previous->facility_id]);

            if ($nowInside === $wasInside) {
                continue;
            }

            $transfers[] = [
                'nurse' => $placement->nurse,
                'movement' => $nowInside ? 'masuk' : 'keluar',
                'date' => $placement->start_date,
                'place' => $nowInside
                    ? 'Dari '.($facilityNames[$previous->facility_id] ?? '-')
                    : 'Ke '.($facilityNames[$placement->facility_id] ?? '-'),
            ];
        }

        return $transfers;
    }

    /**
     * @return array{name: string, grade: string, movement: string, date: string, place: string, key: string, sort: string}
     */
    private function movementRow(string $name, ?string $grade, string $movement, mixed $date, ?string $place): array
    {
        $date = Carbon::parse($date);

        return [
            'name' => $name,
            'grade' => $grade ?? '-',
            'movement' => self::MOVEMENTS[$movement],
            'date' => $date->format('d.m.Y'),
            'place' => $place ?? '-',
            'key' => $movement,
            'sort' => $date->toDateString(),
        ];
    }
}
