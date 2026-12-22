<?php

namespace App\Support;

use App\Contracts\MyCpdRegistry;
use App\Models\Nurse;
use App\Models\NurseCpdRecord;
use App\Models\TrainingType;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SyncMyCpdRecords
{
    public function __construct(private MyCpdRegistry $registry) {}

    /**
     * @return array{stored_count: int, deleted_count: int}
     */
    public function handle(?Nurse $nurse = null): array
    {
        $nurses = Nurse::query()
            ->when($nurse instanceof Nurse, fn ($query) => $query->whereKey($nurse->id))
            ->whereNotNull('ic_no')
            ->get(['id', 'ic_no', 'current_status']);

        $identityNumbers = $nurses
            ->map(fn (Nurse $record): string => IdentityNumber::normalize($record->ic_no))
            ->filter(fn (string $icNo): bool => $icNo !== '')
            ->unique()
            ->values()
            ->all();

        $matches = $this->registry->lookup($identityNumbers);
        $matchesByIc = [];

        foreach ($matches as $match) {
            $matchesByIc[$match['ic_no']][] = $match;
        }

        $trainingTypeIds = TrainingType::query()->pluck('id', 'name');
        $stored = 0;
        $deleted = 0;

        foreach ($nurses as $record) {
            $icNo = IdentityNumber::normalize($record->ic_no);

            if ($icNo === '') {
                continue;
            }

            $result = $this->syncNurse($record, $matchesByIc[$icNo] ?? [], $trainingTypeIds);
            $stored += $result['stored_count'];
            $deleted += $result['deleted_count'];
        }

        return [
            'stored_count' => $stored,
            'deleted_count' => $deleted,
        ];
    }

    /**
     * @param  list<array{ic_no: string, external_id: string, title: string, training_type: string|null, hours: float|int|string, points: int|null, completed_at: string|null, expires_at: string|null, status: string}>  $matches
     * @param  Collection<string, int|string>  $trainingTypeIds
     * @return array{stored_count: int, deleted_count: int}
     */
    private function syncNurse(Nurse $nurse, array $matches, Collection $trainingTypeIds): array
    {
        return DB::transaction(function () use ($nurse, $matches, $trainingTypeIds): array {
            $keptExternalIds = [];
            $stored = 0;

            foreach ($matches as $match) {
                $keptExternalIds[] = $match['external_id'];
                $this->storeRecord($nurse, $match, $trainingTypeIds);
                $stored++;
            }

            $staleQuery = NurseCpdRecord::query()
                ->where('nurse_id', $nurse->id)
                ->where('source', NurseCpdRecord::SOURCE_MYCPD)
                ->whereNotNull('external_id');

            if ($keptExternalIds !== []) {
                $staleQuery->whereNotIn('external_id', $keptExternalIds);
            }

            $deleted = 0;

            foreach ($staleQuery->lockForUpdate()->get() as $stale) {
                AuditLogger::log('delete', $stale, meta: ['mycpd_sync' => true]);
                $stale->delete();
                $deleted++;
            }

            return [
                'stored_count' => $stored,
                'deleted_count' => $deleted,
            ];
        });
    }

    /**
     * @param  array{ic_no: string, external_id: string, title: string, training_type: string|null, hours: float|int|string, points: int|null, completed_at: string|null, expires_at: string|null, status: string}  $match
     * @param  Collection<string, int|string>  $trainingTypeIds
     */
    private function storeRecord(Nurse $nurse, array $match, Collection $trainingTypeIds): void
    {
        $record = NurseCpdRecord::query()->firstOrNew([
            'nurse_id' => $nurse->id,
            'external_id' => $match['external_id'],
        ]);

        $wasExisting = $record->exists;

        $record->fill([
            'training_type_id' => $match['training_type'] !== null
                ? $trainingTypeIds->get($match['training_type'])
                : null,
            'title' => $match['title'],
            'hours' => $match['hours'],
            'points' => $match['points'],
            'completed_at' => $match['completed_at'],
            'expires_at' => $match['expires_at'],
            'status' => $match['status'],
            'source' => NurseCpdRecord::SOURCE_MYCPD,
            'synced_at' => now(),
        ]);
        $record->save();

        if (! $wasExisting) {
            AuditLogger::log('create', $record, meta: ['mycpd_sync' => true]);

            return;
        }

        if ($record->wasChanged()) {
            AuditLogger::log('update', $record, meta: ['mycpd_sync' => true]);
        }
    }
}
