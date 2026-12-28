<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One step of a quota application's history, numbered as in the URS (01–08). Internal steps stay hidden from the facility.
 */
class TpcQuotaEvent extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_internal' => 'boolean'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(TpcQuotaApplication::class, 'tpc_quota_application_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
