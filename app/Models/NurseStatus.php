<?php

namespace App\Models;

use App\Support\NurseStatusCatalog;
use Database\Factories\NurseStatusFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NurseStatus extends Model
{
    /** @use HasFactory<NurseStatusFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => NurseStatusCatalog::forgetCache());
        static::deleted(fn () => NurseStatusCatalog::forgetCache());
    }

    public function nurses(): HasMany
    {
        return $this->hasMany(Nurse::class, 'current_status', 'code');
    }

    public function isSystem(): bool
    {
        return NurseStatusCatalog::isSystemCode($this->code);
    }
}
