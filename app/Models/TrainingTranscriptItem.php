<?php

namespace App\Models;

use Database\Factories\TrainingTranscriptItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingTranscriptItem extends Model
{
    /** @use HasFactory<TrainingTranscriptItemFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'ljm_duration' => 'integer',
        ];
    }

    public function nurseTranscripts(): HasMany
    {
        return $this->hasMany(NurseTrainingTranscript::class);
    }

    public function ljmLabel(): string
    {
        return $this->ljm_duration.' '.$this->unit;
    }
}
