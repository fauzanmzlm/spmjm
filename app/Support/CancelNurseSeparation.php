<?php

namespace App\Support;

use App\Models\Nurse;
use App\Models\NurseSeparation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Undoes a separation recorded in error: restores the nurse's previous status and account role, then removes the
 * record. A role given since the separation is kept.
 */
class CancelNurseSeparation
{
    public static function handle(NurseSeparation $separation, User $actor, string $reason): Nurse
    {
        abort_unless(AccessScope::canManageRecords($actor) && AccessScope::canViewNurse($actor, $separation->nurse), 403);

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['cancel_reason' => 'Sebab batal wajib diisi.']);
        }

        return DB::transaction(function () use ($separation, $reason): Nurse {
            $nurse = Nurse::query()->whereKey($separation->nurse_id)->lockForUpdate()->firstOrFail();

            if ($nurse->isDeceased()) {
                throw ValidationException::withMessages(['cancel_reason' => 'Jururawat ini telah direkod meninggal dunia; batalkan kematian dahulu.']);
            }

            $previousStatus = $separation->previous_status;
            $nurse->forceFill([
                'current_status' => NurseStatusCatalog::exists($previousStatus) && $previousStatus !== NurseStatusCatalog::MENINGGAL
                    ? $previousStatus
                    : NurseStatusCatalog::AKTIF,
            ])->save();

            foreach ($nurse->users()->where('role', 'nurse')->get() as $account) {
                $previousRole = $separation->user_previous_roles[$account->id] ?? null;

                if ($previousRole !== null) {
                    $account->assumeRole($previousRole);
                    AuditLogger::log('update', $account, meta: ['reason' => 'batal_pemisahan']);
                }
            }

            AuditLogger::log('update', $nurse, meta: [
                'pemisahan' => false,
                'was' => $separation->reason,
                'cancel_reason' => $reason,
            ]);

            $separation->delete();

            return $nurse->fresh() ?? $nurse;
        });
    }
}
