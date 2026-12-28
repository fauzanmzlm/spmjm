<?php

namespace App\Support;

use App\Models\Nurse;
use App\Models\NurseSeparation;
use App\Models\User;
use App\Support\Registration\RegistrationWorkflow;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records a nurse leaving the service: marks them inactive, limits their account to their own profile and
 * applications, and keeps what is needed to undo it.
 */
class RecordNurseSeparation
{
    public static function handle(Nurse $nurse, User $actor, string $reason, string $effectiveOn, ?string $notes = null): NurseSeparation
    {
        abort_unless(AccessScope::canManageRecords($actor) && AccessScope::canViewNurse($actor, $nurse), 403);

        if (! array_key_exists($reason, NurseSeparation::REASONS)) {
            throw ValidationException::withMessages(['reason' => 'Sebab pemisahan tidak sah.']);
        }

        if ($effectiveOn > now()->toDateString()) {
            throw ValidationException::withMessages(['effective_on' => 'Tarikh berkuat kuasa tidak boleh selepas hari ini.']);
        }

        return DB::transaction(function () use ($nurse, $actor, $reason, $effectiveOn, $notes): NurseSeparation {
            $nurse = Nurse::query()->whereKey($nurse->id)->lockForUpdate()->firstOrFail();

            if ($nurse->isDeceased()) {
                throw ValidationException::withMessages(['nurse_id' => 'Jururawat ini telah direkod meninggal dunia.']);
            }

            if ($nurse->separation()->exists()) {
                throw ValidationException::withMessages(['nurse_id' => 'Pemisahan jururawat ini telah direkod.']);
            }

            $accounts = $nurse->users()->get();

            $separation = NurseSeparation::query()->create([
                'nurse_id' => $nurse->id,
                'reason' => $reason,
                'effective_on' => $effectiveOn,
                'grade_id' => $nurse->grade_id,
                'facility_id' => $nurse->facility_id,
                'notes' => filled($notes) ? trim($notes) : null,
                'previous_status' => $nurse->current_status,
                'user_was_active' => $accounts->isEmpty() ? null : $accounts->contains('is_active', true),
                'user_previous_roles' => $accounts->pluck('role', 'id')->all(),
                'recorded_by' => $actor->id,
            ]);

            $nurse->forceFill([
                'current_status' => $reason === 'bersara_wajib'
                    ? NurseStatusCatalog::BERSARA_WAJIB
                    : NurseStatusCatalog::TIDAK_AKTIF,
            ])->save();
            AuditLogger::log('update', $nurse, meta: ['pemisahan' => $reason, 'effective_on' => $effectiveOn]);

            RegistrationWorkflow::closeRunning($nurse, 'NA', 'Jururawat telah berpisah daripada perkhidmatan.');

            foreach ($accounts as $account) {
                $account->assumeRole('nurse');
                AuditLogger::log('update', $account, meta: ['reason' => 'pemisahan']);
            }

            return $separation;
        });
    }
}
