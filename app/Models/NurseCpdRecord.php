<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NurseCpdRecord extends Model
{
    public const SOURCE_MYCPD = 'mycpd';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'hours' => 'decimal:2',
            'points' => 'integer',
            'completed_at' => 'date',
            'expires_at' => 'date',
            'synced_at' => 'datetime',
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
