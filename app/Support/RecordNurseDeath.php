<?php

namespace App\Support;

use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\User;
use App\Support\Registration\RegistrationWorkflow;
use Illuminate\Support\Facades\DB;

class RecordNurseDeath
{
    public static function handle(Nurse $nurse, string $diedOn, string $notes): Nurse
    {
        return DB::transaction(function () use ($nurse, $diedOn, $notes): Nurse {
            $nurse = Nurse::query()->whereKey($nurse->id)->lockForUpdate()->firstOrFail();
            $alreadyDeceased = $nurse->isDeceased();

            if ($alreadyDeceased) {
                $nurse->forceFill([
                    'died_on' => $diedOn,
                    'death_notes' => $notes,
                    'current_status' => NurseStatusCatalog::MENINGGAL,
                ])->save();

                AuditLogger::log('update', $nurse, meta: [
                    'meninggal' => true,
                    'died_on' => $diedOn,
                ]);

                return $nurse->fresh(['grade', 'user']) ?? $nurse;
            }

            $licenses = $nurse->licenses()
                ->where('status', 'aktif')
                ->whereHas('licenseType', fn ($query) => $query->whereIn('code', ['APC', 'RON', 'TPC']))
                ->get();

            $user = $nurse->user;

            $nurse->forceFill([
                'died_on' => $diedOn,
                'death_notes' => $notes,
                'current_status' => NurseStatusCatalog::MENINGGAL,
                'death_snapshot' => [
                    'previous_status' => $nurse->current_status,
                    'user_was_active' => $user instanceof User ? (bool) $user->is_active : null,
                    'expired_license_ids' => $licenses->pluck('id')->map(fn (mixed $id): int => (int) $id)->values()->all(),
                ],
            ])->save();

            AuditLogger::log('update', $nurse, meta: [
                'meninggal' => true,
                'died_on' => $diedOn,
            ]);

            foreach ($licenses as $license) {
                /** @var NurseLicense $license */
                $license->forceFill(['status' => 'luput'])->save();
                AuditLogger::log('update', $license, meta: ['reason' => 'meninggal']);
            }

            if ($user instanceof User) {
                $user->forceFill(['is_active' => false])->save();
                AuditLogger::log('update', $user, meta: ['reason' => 'meninggal']);
            }

            // After the account is closed, so nobody writes to it.
            RegistrationWorkflow::closeRunning($nurse, null, 'Jururawat telah direkod meninggal dunia.');

            return $nurse->fresh(['grade', 'user']) ?? $nurse;
        });
    }
}
