<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LicenseType extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'requires_tpc' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(NurseLicense::class);
    }
}
