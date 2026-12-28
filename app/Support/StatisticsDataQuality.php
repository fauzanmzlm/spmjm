<?php

namespace App\Support;

use App\Models\Facility;
use App\Models\Nurse;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Finds active nurse and facility records whose gaps would skew the KKM statistics (BKJ-BOR-AHK returns).
 */
class StatisticsDataQuality
{
    public const RETIREMENT_AGE = 60;

    /**
     * @var array<string, string>
     */
    public const ISSUES = [
        'tiada_gred' => 'Tiada gred',
        'tiada_fasiliti' => 'Tiada fasiliti',
        'fasiliti_tidak_lengkap' => 'Fasiliti tanpa negeri/jenis/sektor',
        'tiada_jantina' => 'Tiada jantina',
        'tiada_bangsa' => 'Tiada bangsa',
        'tiada_tarikh_lahir' => 'Tiada tarikh lahir',
        'melepasi_umur_bersara' => 'Umur 60 tahun ke atas tetapi masih aktif',
    ];

    /**
     * @var array<string, string>
     */
    public const ISSUE_COLORS = [
        'semua' => 'primary',
        'tiada_gred' => 'danger',
        'tiada_fasiliti' => 'warning',
        'fasiliti_tidak_lengkap' => 'orange',
        'tiada_jantina' => 'purple',
        'tiada_bangsa' => 'cyan',
        'tiada_tarikh_lahir' => 'teal',
        'melepasi_umur_bersara' => 'rose',
    ];

    /**
     * @var array<string, string>
     */
    public const FACILITY_FIELD_COLORS = [
        'Negeri' => 'warning',
        'Jenis' => 'info',
        'Sektor' => 'orange',
    ];

    /**
     * Active nurses the user may see, except those at facilities outside KKM. Statistics count no others.
     */
    public static function activeNurses(?User $user): Builder
    {
        return RegionFacilities::withoutNonKkm(AccessScope::nurses(Nurse::query(), $user), 'nurses.facility_id')->where('current_status', 'aktif');
    }

    public static function applyIssue(Builder $query, string $issue): Builder
    {
        return match ($issue) {
            'tiada_gred' => $query->whereNull('grade_id'),
            'tiada_fasiliti' => $query->whereNull('facility_id'),
            'fasiliti_tidak_lengkap' => $query->whereHas('facility', fn (Builder $facility): Builder => self::incompleteFacility($facility)),
            'tiada_jantina' => $query->where(fn (Builder $nurse): Builder => $nurse->whereNull('gender')->orWhere('gender', '')),
            'tiada_bangsa' => $query->whereNull('race_id'),
            'tiada_tarikh_lahir' => $query->whereNull('date_of_birth'),
            'melepasi_umur_bersara' => $query->whereDate('date_of_birth', '<=', now()->subYears(self::RETIREMENT_AGE)->toDateString()),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public static function applyAnyIssue(Builder $query): Builder
    {
        return $query->where(function (Builder $nurse): void {
            foreach (array_keys(self::ISSUES) as $issue) {
                $nurse->orWhere(fn (Builder $match): Builder => self::applyIssue($match, $issue));
            }
        });
    }

    public static function nursesWithIssue(?User $user, string $issue): Builder
    {
        $query = self::activeNurses($user)->with('facility');

        return $issue === 'semua'
            ? self::applyAnyIssue($query)
            : self::applyIssue($query, $issue);
    }

    public static function issueColor(string $issue): string
    {
        return self::ISSUE_COLORS[$issue] ?? 'gray';
    }

    public static function issueColorForLabel(string $label): string
    {
        $issue = array_search($label, self::ISSUES, true);

        return is_string($issue) ? self::issueColor($issue) : 'gray';
    }

    /**
     * @return list<string>
     */
    public static function issueKeysOn(Nurse $nurse): array
    {
        $issues = [];

        if ($nurse->grade_id === null) {
            $issues[] = 'tiada_gred';
        }

        if ($nurse->facility_id === null) {
            $issues[] = 'tiada_fasiliti';
        }

        if ($nurse->facility && self::facilityIsIncomplete($nurse->facility)) {
            $issues[] = 'fasiliti_tidak_lengkap';
        }

        if (blank($nurse->gender)) {
            $issues[] = 'tiada_jantina';
        }

        if ($nurse->race_id === null) {
            $issues[] = 'tiada_bangsa';
        }

        if ($nurse->date_of_birth === null) {
            $issues[] = 'tiada_tarikh_lahir';
        } elseif ($nurse->date_of_birth->lte(now()->subYears(self::RETIREMENT_AGE)->startOfDay())) {
            $issues[] = 'melepasi_umur_bersara';
        }

        return $issues;
    }

    /**
     * @return list<string>
     */
    public static function issueLabelsOn(Nurse $nurse): array
    {
        return array_map(
            fn (string $issue): string => self::ISSUES[$issue],
            self::issueKeysOn($nurse),
        );
    }

    /**
     * @return list<string>
     */
    public static function missingFacilityFields(Facility $facility): array
    {
        return array_values(array_filter([
            blank($facility->state_id) ? 'Negeri' : null,
            blank($facility->type) ? 'Jenis' : null,
            blank($facility->sector) ? 'Sektor' : null,
        ]));
    }

    public static function facilityIsIncomplete(Facility $facility): bool
    {
        return self::missingFacilityFields($facility) !== [];
    }

    public static function applyMissingFacilityField(Builder $facility, string $field): Builder
    {
        return match ($field) {
            'Negeri' => $facility->whereNull('state_id'),
            'Jenis' => $facility->whereNull('type'),
            'Sektor' => $facility->whereNull('sector'),
            default => $facility->whereRaw('1 = 0'),
        };
    }

    /**
     * @return array{active: int, with_issues: int, issues: array<string, int>}
     */
    public static function summary(?User $user): array
    {
        $issues = [];

        foreach (array_keys(self::ISSUES) as $issue) {
            $issues[$issue] = self::applyIssue(self::activeNurses($user), $issue)->count();
        }

        return [
            'active' => self::activeNurses($user)->count(),
            'with_issues' => self::applyAnyIssue(self::activeNurses($user))->count(),
            'issues' => $issues,
        ];
    }

    /**
     * Issue keys for each of the given nurse IDs.
     *
     * @param  list<int>  $nurseIds
     * @return array<int, list<string>>
     */
    public static function issuesFor(array $nurseIds): array
    {
        $issuesByNurse = array_fill_keys($nurseIds, []);

        if ($nurseIds === []) {
            return $issuesByNurse;
        }

        foreach (array_keys(self::ISSUES) as $issue) {
            $matchingIds = self::applyIssue(Nurse::query()->whereKey($nurseIds), $issue)->pluck('id');

            foreach ($matchingIds as $nurseId) {
                $issuesByNurse[(int) $nurseId][] = $issue;
            }
        }

        return $issuesByNurse;
    }

    /**
     * KKM facilities in the user's region that are missing the hierarchy fields used to group statistics.
     */
    public static function incompleteFacilities(?User $user): Builder
    {
        $query = self::incompleteFacility(Facility::query()->kkm());

        if (! $user || $user->isRole('matron')) {
            return $query->whereRaw('1 = 0');
        }

        return match ($user->regionLevel()) {
            'fasiliti' => $query->whereKey(Facility::selfAndDescendantIds((int) $user->facility_id)),
            'negeri' => $query->where('state_id', $user->state_id),
            default => $query,
        };
    }

    private static function incompleteFacility(Builder $facility): Builder
    {
        return $facility->where(fn (Builder $missing): Builder => $missing
            ->whereNull('state_id')
            ->orWhereNull('type')
            ->orWhereNull('sector'));
    }
}
