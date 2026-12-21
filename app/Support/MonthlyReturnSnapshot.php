<?php

namespace App\Support;

use App\Models\State;
use App\Models\User;

/**
 * Freezes every AHK report of one state for one month, so the return KKM receives does not change as records are edited.
 *
 * Identity card numbers are always masked: the snapshot is kept and exported, so it holds no more personal data than KKM needs.
 */
class MonthlyReturnSnapshot
{
    public const VERSION = 1;

    /**
     * AHK 6 lists every qualified nurse in the state; this bounds a pathological snapshot, not a real one.
     */
    public const AHK6_ROW_LIMIT = 20000;

    /**
     * @return array<string, mixed>
     */
    public static function build(User $user, State $state, string $period): array
    {
        $statistics = new NursingStatistics($user, $state->id);
        $establishment = new EstablishmentStatistics($user, $state->id);
        $movements = new WorkforceMovementStatistics($user, $period, $state->id);
        $ahk6 = $statistics->ahk6(self::AHK6_ROW_LIMIT);

        return [
            'version' => self::VERSION,
            'state' => $state->name,
            'state_code' => $state->code,
            'period' => $period,
            'generated_at' => now()->toIso8601String(),
            'summary' => $statistics->summary(),
            'establishment' => $establishment->summary(),
            'ahk1' => $movements->ahk1(),
            'ahk1_rows' => self::maskIdentityNumbers($movements->ahk1Rows()),
            'ahk2' => $establishment->ahk2(),
            'ahk3' => $establishment->ahk3(),
            'ahk4' => $establishment->ahk4(),
            'ahk5' => $statistics->ahk5(),
            'ahk7' => $statistics->ahk7(),
            'ahk13' => $statistics->ahk13(),
            'ahk6' => ['total' => $ahk6['total'], 'rows' => self::maskIdentityNumbers($ahk6['rows'])],
            'gainlost' => $movements->gainLost(),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private static function maskIdentityNumbers(array $rows): array
    {
        return array_map(function (array $row): array {
            $ic = (string) ($row['ic'] ?? '');

            if ($ic !== '' && ! str_contains($ic, '*') && $ic !== '-') {
                $row['ic'] = AccessScope::maskIc($ic, null);
            }

            return $row;
        }, $rows);
    }
}
