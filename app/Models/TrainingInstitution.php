<?php

namespace App\Models;

use Database\Factories\TrainingInstitutionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingInstitution extends Model
{
    /** @use HasFactory<TrainingInstitutionFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function nurses(): HasMany
    {
        return $this->hasMany(Nurse::class);
    }
}
