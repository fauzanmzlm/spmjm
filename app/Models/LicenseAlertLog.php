<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LicenseAlertLog extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['alert_date' => 'date'];
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(NurseLicense::class, 'nurse_license_id');
    }
}
