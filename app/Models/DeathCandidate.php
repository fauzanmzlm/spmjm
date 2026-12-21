<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeathCandidate extends Model
{
    public const SOURCE_JPN = 'jpn';

    public const SOURCE_IMPORT = 'import';

    public const SOURCE_MANUAL = 'manual';

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_REJECTED = 'rejected';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'died_on' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(Nurse::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function nameDiffers(): bool
    {
        if (! filled($this->source_name) || ! $this->nurse) {
            return false;
        }

        return mb_strtolower(trim((string) $this->source_name)) !== mb_strtolower(trim((string) $this->nurse->name));
    }

    /**
     * @param  Builder<DeathCandidate>  $query
     * @return Builder<DeathCandidate>
     */
    public function scopeNameWarning(Builder $query, bool $differs): Builder
    {
        $mismatch = function (Builder $query): void {
            $query->whereNotNull('source_name')
                ->where('source_name', '!=', '')
                ->whereHas('nurse', function (Builder $nurseQuery): void {
                    $nurseQuery->whereRaw('LOWER(TRIM(death_candidates.source_name)) != LOWER(TRIM(nurses.name))');
                });
        };

        if ($differs) {
            return $query->where($mismatch);
        }

        return $query->whereNot($mismatch);
    }
}
