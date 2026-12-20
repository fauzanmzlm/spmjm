<?php

namespace App\Support;

use App\Models\Nurse;
use App\Models\NurseTrainingTranscript;
use App\Models\TrainingTranscriptItem;
use Illuminate\Support\Collection;

class TrainingTranscript
{
    /**
     * @return array{
     *     rows: Collection<int, array{item: TrainingTranscriptItem, recorded: int|null}>,
     *     theoryTotal: int,
     *     practicalTotal: int,
     *     nursingSciencesTotal: int
     * }
     */
    public static function present(Nurse $nurse): array
    {
        $nurse->loadMissing('trainingTranscripts');

        $recordedByItem = $nurse->trainingTranscripts->pluck('recorded_duration', 'training_transcript_item_id');
        $items = TrainingTranscriptItem::query()->orderBy('sort_order')->get();

        $rows = $items->map(fn (TrainingTranscriptItem $item): array => [
            'item' => $item,
            'recorded' => $recordedByItem[$item->id] ?? null,
        ]);

        return [
            'rows' => $rows,
            'theoryTotal' => self::sumGroup($rows, ['teori', 'sains']),
            'practicalTotal' => self::sumGroup($rows, ['amali']),
            'nursingSciencesTotal' => self::sumGroup($rows, ['sains']),
        ];
    }

    /**
     * @param  array<int|string, int|string|null>  $recordedByItem
     */
    public static function sync(Nurse $nurse, array $recordedByItem): void
    {
        foreach (TrainingTranscriptItem::query()->orderBy('sort_order')->get() as $item) {
            $value = $recordedByItem[$item->id] ?? null;
            $duration = filled($value) ? (int) $value : null;

            NurseTrainingTranscript::query()->updateOrCreate(
                [
                    'nurse_id' => $nurse->id,
                    'training_transcript_item_id' => $item->id,
                ],
                ['recorded_duration' => $duration],
            );
        }
    }

    /**
     * @param  Collection<int, array{item: TrainingTranscriptItem, recorded: int|null}>  $rows
     * @param  list<string>  $groups
     */
    private static function sumGroup(Collection $rows, array $groups): int
    {
        return (int) $rows
            ->filter(fn (array $row): bool => in_array($row['item']->group, $groups, true))
            ->sum(fn (array $row): int => (int) ($row['recorded'] ?? 0));
    }
}
