<?php

namespace App\Support;

use App\Models\Facility;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * KKM facilities a statistics user may report on: their region (facility, state or nation) narrowed by the page filters.
 */
class RegionFacilities
{
    public function __construct(
        private ?User $user,
        private ?int $stateId = null,
        private ?string $sector = null,
        private ?int $facilityId = null,
    ) {}

    /**
     * Whether no region or filter applies, so records without a facility also count.
     */
    public function isUnrestricted(): bool
    {
        return $this->user?->regionLevel() === 'kebangsaan'
            && ! $this->stateId
            && ! $this->sector
            && ! $this->facilityId;
    }

    public function query(): Builder
    {
        $query = Facility::query()->kkm();

        if (! $this->user) {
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
     * Limit a query whose facility is held in the given column to these facilities. Nationwide, records without a
     * facility still count, but those of facilities outside KKM never do.
     */
    public function constrain(Builder $query, string $column): Builder
    {
        if ($this->isUnrestricted()) {
            return self::withoutNonKkm($query, $column);
        }

        return $query->whereIn($column, $this->query()->select('facilities.id'));
    }

    /**
     * Drop records that belong to a facility outside KKM, keeping those with no facility.
     */
    public static function withoutNonKkm(Builder $query, string $column): Builder
    {
        return $query->where(fn (Builder $record): Builder => $record
            ->whereNull($column)
            ->orWhereIn($column, Facility::query()->kkm()->select('facilities.id')));
    }

    /**
     * @return array<int, true>
     */
    public function idSet(): array
    {
        return array_fill_keys($this->query()->pluck('id')->map(fn (mixed $id): int => (int) $id)->all(), true);
    }
}
