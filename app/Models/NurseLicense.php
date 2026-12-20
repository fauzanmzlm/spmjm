<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NurseLicense extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'expires_at' => 'date',
            'year' => 'integer',
            'cpd_points' => 'integer',
            'metadata_json' => 'array',
        ];
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(Nurse::class);
    }

    public function licenseType(): BelongsTo
    {
        return $this->belongsTo(LicenseType::class);
    }

    public function apcType(): BelongsTo
    {
        return $this->belongsTo(ApcType::class);
    }

    public function alertLogs(): HasMany
    {
        return $this->hasMany(LicenseAlertLog::class);
    }

    public function daysUntilExpiry(): ?int
    {
        return $this->expires_at?->startOfDay()->diffInDays(now()->startOfDay(), false) * -1;
    }
}
