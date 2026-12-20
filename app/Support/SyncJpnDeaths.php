<?php

namespace App\Support;

use App\Contracts\JpnDeathRegistry;
use App\Models\DeathCandidate;
use App\Models\JpnSyncRun;
use App\Models\Nurse;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Throwable;

class SyncJpnDeaths
{
    public function __construct(private JpnDeathRegistry $registry) {}

    public function handle(): JpnSyncRun
    {
        $run = JpnSyncRun::query()->create([
            'started_at' => now(),
            'status' => JpnSyncRun::STATUS_RUNNING,
        ]);

        try {
            $nurses = Nurse::query()
                ->where('current_status', '!=', 'meninggal')
                ->whereNotNull('ic_no')
                ->get(['id', 'ic_no', 'name', 'current_status']);

            $identityNumbers = $nurses
                ->map(fn (Nurse $nurse): string => IdentityNumber::normalize($nurse->ic_no))
                ->filter(fn (string $icNo): bool => IdentityNumber::isMalaysianIc($icNo))
                ->unique()
                ->values()
                ->all();

            $matches = $this->registry->lookup($identityNumbers);
            $created = 0;
            $skipped = 0;

            $nursesByIc = $nurses->keyBy(fn (Nurse $nurse): string => IdentityNumber::normalize($nurse->ic_no));

            foreach ($matches as $match) {
                $nurse = $nursesByIc->get($match['ic_no']);

                if (! $nurse instanceof Nurse || $nurse->isDeceased()) {
                    $skipped++;

                    continue;
                }

                $createdCandidate = $this->createPendingCandidate($nurse, $match);

                if ($createdCandidate) {
                    $created++;
                } else {
                    $skipped++;
                }
            }

            $run->forceFill([
                'finished_at' => now(),
                'status' => JpnSyncRun::STATUS_COMPLETED,
                'submitted_count' => count($identityNumbers),
                'matched_count' => count($matches),
                'created_count' => $created,
                'skipped_count' => $skipped,
            ])->save();

            if ($created > 0) {
                $this->notifyReviewers($created);
            }

            AuditLogger::log('update', $run, meta: [
                'jpn_sync' => true,
                'created_count' => $created,
            ]);

            return $run->fresh() ?? $run;
        } catch (Throwable $exception) {
            $run->forceFill([
                'finished_at' => now(),
                'status' => JpnSyncRun::STATUS_FAILED,
                'error_message' => $exception->getMessage(),
            ])->save();

            throw $exception;
        }
    }

    /**
     * @param  array{ic_no: string, name: string, died_on: string, notes: string|null}  $match
     */
    private function createPendingCandidate(Nurse $nurse, array $match): bool
    {
        return DB::transaction(function () use ($nurse, $match): bool {
            $lockedNurse = Nurse::query()->whereKey($nurse->id)->lockForUpdate()->first();

            if (! $lockedNurse || $lockedNurse->isDeceased()) {
                return false;
            }

            $hasPending = DeathCandidate::query()
                ->where('nurse_id', $lockedNurse->id)
                ->pending()
                ->lockForUpdate()
                ->exists();

            if ($hasPending) {
                return false;
            }

            DeathCandidate::query()->create([
                'nurse_id' => $lockedNurse->id,
                'ic_no' => $match['ic_no'],
                'source' => DeathCandidate::SOURCE_JPN,
                'source_name' => $match['name'] !== '' ? $match['name'] : null,
                'died_on' => $match['died_on'],
                'notes' => $match['notes'],
                'status' => DeathCandidate::STATUS_PENDING,
            ]);

            return true;
        });
    }

    private function notifyReviewers(int $created): void
    {
        $recipients = User::query()
            ->whereIn('role', ['hr', 'admin'])
            ->get();

        Notification::make()
            ->title('Calon kematian JPN menunggu pengesahan')
            ->body($created.' rekod baharu daripada semakan JPN.')
            ->warning()
            ->sendToDatabase($recipients);
    }
}
