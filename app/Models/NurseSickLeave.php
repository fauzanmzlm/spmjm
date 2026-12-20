<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\NurseSickLeaveFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class NurseSickLeave extends Model
{
    /** @use HasFactory<NurseSickLeaveFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'started_on' => 'date',
            'ended_on' => 'date',
            'duration_days' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (NurseSickLeave $sickLeave): void {
            if (! $sickLeave->started_on || ! $sickLeave->ended_on) {
                return;
            }

            $sickLeave->duration_days = self::inclusiveDurationDays(
                $sickLeave->started_on,
                $sickLeave->ended_on,
            );
        });
    }

    public static function inclusiveDurationDays(mixed $startedOn, mixed $endedOn): int
    {
        $start = $startedOn instanceof CarbonInterface
            ? $startedOn->copy()->startOfDay()
            : Carbon::parse($startedOn)->startOfDay();
        $end = $endedOn instanceof CarbonInterface
            ? $endedOn->copy()->startOfDay()
            : Carbon::parse($endedOn)->startOfDay();

        return (int) $start->diffInDays($end, absolute: true) + 1;
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(Nurse::class);
    }
}
