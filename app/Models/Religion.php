<?php

namespace App\Models;

use Database\Factories\ReligionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Religion extends Model
{
    /** @use HasFactory<ReligionFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function nurses(): HasMany
    {
        return $this->hasMany(Nurse::class);
    }
}
