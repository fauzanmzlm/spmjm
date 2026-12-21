<?php

namespace App\Support;

use App\Models\DeathCandidate;
use App\Models\Nurse;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewDeathCandidate
{
    public static function confirm(DeathCandidate $candidate, User $reviewer): DeathCandidate
    {
        abort_unless(AccessScope::canManageDeathRecords($reviewer), 403);

        return DB::transaction(function () use ($candidate, $reviewer): DeathCandidate {
            $candidate = DeathCandidate::query()
                ->with('nurse')
                ->whereKey($candidate->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($candidate->status !== DeathCandidate::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Calon ini sudah disemak.',
                ]);
            }

            $nurse = $candidate->nurse;

            if (! $nurse instanceof Nurse) {
                throw ValidationException::withMessages([
                    'nurse_id' => 'Jururawat dengan No. KP ini tidak dijumpai.',
                ]);
            }

            $diedOn = $candidate->died_on?->toDateString();

            if (! $diedOn) {
                throw ValidationException::withMessages([
                    'died_on' => 'Tarikh Meninggal wajib diisi.',
                ]);
            }

            if ($diedOn > now()->toDateString()) {
                throw ValidationException::withMessages([
                    'died_on' => 'Tarikh Meninggal tidak boleh melebihi hari ini.',
                ]);
            }

            if ($nurse->date_of_birth && $diedOn < $nurse->date_of_birth->toDateString()) {
                throw ValidationException::withMessages([
                    'died_on' => 'Tarikh Meninggal tidak boleh sebelum tarikh lahir.',
                ]);
            }

            $notes = filled($candidate->notes)
                ? (string) $candidate->notes
                : 'Disahkan daripada '.Labels::deathSource($candidate->source);

            RecordNurseDeath::handle($nurse, $diedOn, $notes);

            $candidate->forceFill([
                'status' => DeathCandidate::STATUS_CONFIRMED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ])->save();

            AuditLogger::log('update', $candidate, meta: [
                'death_candidate' => 'confirmed',
                'nurse_id' => $nurse->id,
            ]);

            return $candidate->fresh(['nurse']) ?? $candidate;
        });
    }

    /**
     * @param  Collection<int, DeathCandidate>  $candidates
     */
    public static function confirmMany(Collection $candidates, User $reviewer): int
    {
        $confirmed = 0;

        foreach ($candidates as $candidate) {
            self::confirm($candidate, $reviewer);
            $confirmed++;
        }

        return $confirmed;
    }

    public static function reject(DeathCandidate $candidate, User $reviewer, string $reason): DeathCandidate
    {
        abort_unless(AccessScope::canManageDeathRecords($reviewer), 403);

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reject_reason' => 'Sebab tolak wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($candidate, $reviewer, $reason): DeathCandidate {
            $candidate = DeathCandidate::query()
                ->whereKey($candidate->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($candidate->status !== DeathCandidate::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Calon ini sudah disemak.',
                ]);
            }

            $candidate->forceFill([
                'status' => DeathCandidate::STATUS_REJECTED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'reject_reason' => $reason,
            ])->save();

            AuditLogger::log('update', $candidate, meta: [
                'death_candidate' => 'rejected',
            ]);

            return $candidate->fresh() ?? $candidate;
        });
    }
}
