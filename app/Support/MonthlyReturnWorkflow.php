<?php

namespace App\Support;

use App\Models\State;
use App\Models\StatisticsReturn;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Monthly AHK return from a JKN to KKM: one state officer generates the snapshot, a second verifies and submits it,
 * and KKM may send it back for correction.
 */
class MonthlyReturnWorkflow
{
    /**
     * Users who may open the return tracker: staff who see movements, at state or national level.
     */
    public static function canView(?User $user): bool
    {
        return AccessScope::canViewWorkforceMovements($user)
            && in_array($user?->regionLevel(), ['negeri', 'kebangsaan'], true);
    }

    /**
     * Months that may still be generated: the current one and the one before, so a return can be sent early in the next month.
     *
     * @return list<string>
     */
    public static function preparablePeriods(): array
    {
        return [now()->format('Y-m'), now()->startOfMonth()->subMonth()->format('Y-m')];
    }

    public static function canPrepare(?User $user, State $state, string $period, ?StatisticsReturn $return): bool
    {
        return self::isStateOfficer($user, $state->id)
            && in_array($period, self::preparablePeriods(), true)
            && ($return === null || $return->isEditable());
    }

    /**
     * Generates (or regenerates) the state's draft return for the month from the live records.
     */
    public static function prepare(User $user, State $state, string $period): StatisticsReturn
    {
        return DB::transaction(function () use ($user, $state, $period): StatisticsReturn {
            $return = StatisticsReturn::query()
                ->where('state_id', $state->id)
                ->where('period', $period)
                ->lockForUpdate()
                ->first();

            abort_unless(self::canPrepare($user, $state, $period, $return), 403);

            $attributes = [
                'status' => StatisticsReturn::STATUS_DRAFT,
                'snapshot' => MonthlyReturnSnapshot::build($user, $state, $period),
                'generated_at' => now(),
                'prepared_by' => $user->id,
                'submitted_by' => null,
                'submitted_at' => null,
            ];

            if ($return) {
                $return->update($attributes);
                AuditLogger::log('update', $return, meta: ['reten' => 'jana_semula', 'period' => $period]);

                return $return;
            }

            $return = StatisticsReturn::query()->create(['state_id' => $state->id, 'period' => $period] + $attributes);
            AuditLogger::log('create', $return, meta: ['reten' => 'jana', 'period' => $period]);

            return $return;
        });
    }

    /**
     * A draft is verified by a second officer of the same state, never by the one who generated it.
     */
    public static function canSubmit(?User $user, StatisticsReturn $return): bool
    {
        return self::isStateOfficer($user, $return->state_id)
            && $return->status === StatisticsReturn::STATUS_DRAFT
            && $user->id !== $return->prepared_by;
    }

    public static function submit(User $user, StatisticsReturn $return): void
    {
        abort_unless(self::canSubmit($user, $return), 403);

        $return->update([
            'status' => StatisticsReturn::STATUS_SUBMITTED,
            'submitted_by' => $user->id,
            'submitted_at' => now(),
        ]);

        AuditLogger::log('update', $return, meta: ['reten' => 'hantar', 'period' => $return->period]);
    }

    public static function canSendBack(?User $user, StatisticsReturn $return): bool
    {
        return AccessScope::canManageRecords($user)
            && $user->regionLevel() === 'kebangsaan'
            && $return->status === StatisticsReturn::STATUS_SUBMITTED;
    }

    public static function sendBack(User $user, StatisticsReturn $return, string $remarks): void
    {
        abort_unless(self::canSendBack($user, $return), 403);

        if (trim($remarks) === '') {
            throw ValidationException::withMessages(['return_remarks' => 'Nyatakan sebab reten dikembalikan.']);
        }

        $return->update([
            'status' => StatisticsReturn::STATUS_RETURNED,
            'returned_by' => $user->id,
            'returned_at' => now(),
            'return_remarks' => trim($remarks),
        ]);

        AuditLogger::log('update', $return, meta: ['reten' => 'kembalikan', 'period' => $return->period]);
    }

    /**
     * The state's own officers may download any version; KKM sees only returns the state has submitted.
     */
    public static function canDownload(?User $user, StatisticsReturn $return): bool
    {
        if (! self::canView($user)) {
            return false;
        }

        if ($user->regionLevel() === 'kebangsaan') {
            return $return->status === StatisticsReturn::STATUS_SUBMITTED;
        }

        return (int) $user->state_id === (int) $return->state_id;
    }

    private static function isStateOfficer(?User $user, int $stateId): bool
    {
        return AccessScope::canManageRecords($user)
            && $user->regionLevel() === 'negeri'
            && (int) $user->state_id === $stateId;
    }
}
