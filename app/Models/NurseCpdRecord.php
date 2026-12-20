<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NurseCpdRecord extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'hours' => 'decimal:2',
            'completed_at' => 'date',
            'expires_at' => 'date',
        ];
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(Nurse::class);
    }

    public function trainingType(): BelongsTo
    {
        return $this->belongsTo(TrainingType::class);
    }
}
