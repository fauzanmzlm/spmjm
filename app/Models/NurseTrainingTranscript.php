<?php

namespace App\Models;

use Database\Factories\NurseTrainingTranscriptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NurseTrainingTranscript extends Model
{
    /** @use HasFactory<NurseTrainingTranscriptFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'recorded_duration' => 'integer',
        ];
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(Nurse::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(TrainingTranscriptItem::class, 'training_transcript_item_id');
    }
}
