<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelNurseDeath
{
    public static function handle(Nurse $nurse, User $actor, string $reason): Nurse
    {
        abort_unless(AccessScope::canManageDeathRecords($actor), 403);

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'cancel_reason' => 'Sebab batal wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($nurse, $reason): Nurse {
            $nurse = Nurse::query()->whereKey($nurse->id)->lockForUpdate()->firstOrFail();

            if (! $nurse->isDeceased()) {
                throw ValidationException::withMessages([
                    'status' => 'Jururawat ini tidak berstatus meninggal dunia.',
                ]);
            }

            $snapshot = is_array($nurse->death_snapshot) ? $nurse->death_snapshot : null;
            $previousStatus = self::previousStatus($snapshot);

            $nurse->forceFill([
                'current_status' => $previousStatus,
                'died_on' => null,
                'death_notes' => null,
                'death_snapshot' => null,
            ])->save();

            if ($snapshot !== null) {
                self::restoreFromSnapshot($nurse, $snapshot);
            } else {
                self::restoreFromAudit($nurse);
            }

            AuditLogger::log('update', $nurse, meta: [
                'meninggal' => false,
                'cancel_reason' => $reason,
            ]);

            return $nurse->fresh(['grade', 'user']) ?? $nurse;
        });
    }

    /**
     * @param  array<string, mixed>|null  $snapshot
     */
    private static function previousStatus(?array $snapshot): string
    {
        $status = $snapshot['previous_status'] ?? null;

        if (is_string($status) && $status !== NurseStatusCatalog::MENINGGAL && NurseStatusCatalog::exists($status)) {
            return $status;
        }

        return NurseStatusCatalog::AKTIF;
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private static function restoreFromSnapshot(Nurse $nurse, array $snapshot): void
    {
        $licenseIds = collect($snapshot['expired_license_ids'] ?? [])
            ->map(fn (mixed $id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($licenseIds !== []) {
            $licenses = $nurse->licenses()
                ->whereKey($licenseIds)
                ->where('status', 'luput')
                ->get();

            foreach ($licenses as $license) {
                /** @var NurseLicense $license */
                $license->forceFill(['status' => 'aktif'])->save();
                AuditLogger::log('update', $license, meta: ['reason' => 'batal_kematian']);
            }
        }

        // Deaths recorded before nurses could have several accounts only say whether the one account was open.
        $closedIds = $snapshot['closed_user_ids'] ?? (($snapshot['user_was_active'] ?? null) === true ? [$nurse->user?->id] : []);

        self::reactivate($nurse->users()->whereKey($closedIds)->get());
    }

    private static function restoreFromAudit(Nurse $nurse): void
    {
        $licenses = $nurse->licenses()
            ->where('status', 'luput')
            ->whereHas('licenseType', fn (Builder $query): Builder => $query->whereIn('code', ['APC', 'RON', 'TPC']))
            ->get();

        foreach ($licenses as $license) {
            /** @var NurseLicense $license */
            if (! self::wasChangedForDeath(NurseLicense::class, (int) $license->id)) {
                continue;
            }

            $license->forceFill(['status' => 'aktif'])->save();
            AuditLogger::log('update', $license, meta: ['reason' => 'batal_kematian']);
        }

        self::reactivate($nurse->users()->get()->filter(
            fn (User $account): bool => self::wasChangedForDeath(User::class, (int) $account->id),
        ));
    }

    /**
     * @param  Collection<int, User>  $accounts
     */
    private static function reactivate(Collection $accounts): void
    {
        foreach ($accounts->where('is_active', false) as $account) {
            $account->forceFill(['is_active' => true])->save();
            AuditLogger::log('update', $account, meta: ['reason' => 'batal_kematian']);
        }
    }

    private static function wasChangedForDeath(string $targetType, int $targetId): bool
    {
        return AuditLog::query()
            ->where('target_type', $targetType)
            ->where('target_id', $targetId)
            ->where('meta->reason', 'meninggal')
            ->exists();
    }
}
