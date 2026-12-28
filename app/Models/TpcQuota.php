<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\TpcQuotaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One period in which a facility may employ up to `count` foreign nurses. Legacy periods were approved outside this system.
 */
class TpcQuota extends Model
{
    /** @use HasFactory<TpcQuotaFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'expires_on' => 'date',
            'is_legacy' => 'boolean',
            'reminded_at' => 'datetime',
        ];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(TpcQuotaApplication::class, 'tpc_quota_application_id');
    }

    /**
     * The facility's quota in force on the given date, today by default. A quota is still valid on its last day.
     */
    public static function currentFor(int $facilityId, ?CarbonInterface $on = null): ?self
    {
        $date = ($on ?? now())->toDateString();

        return self::query()
            ->where('facility_id', $facilityId)
            ->where(fn ($query) => $query->whereNull('starts_on')->orWhereDate('starts_on', '<=', $date))
            ->whereDate('expires_on', '>=', $date)
            ->orderByDesc('expires_on')
            ->first();
    }

    /**
     * The facility's last quota period, whether it has ended, is running or has yet to start.
     */
    public static function latestFor(int $facilityId): ?self
    {
        return self::query()->where('facility_id', $facilityId)->orderByDesc('expires_on')->first();
    }
}
