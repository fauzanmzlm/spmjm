<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JpnSyncRun extends Model
{
    public const STATUS_RUNNING = 'running';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'submitted_count' => 'integer',
            'matched_count' => 'integer',
            'created_count' => 'integer',
            'skipped_count' => 'integer',
        ];
    }
}
