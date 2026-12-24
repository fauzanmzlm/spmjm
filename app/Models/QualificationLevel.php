<?php

namespace App\Models;

use Database\Factories\QualificationLevelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QualificationLevel extends Model
{
    /** @use HasFactory<QualificationLevelFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function nurseProfessionalQualifications(): HasMany
    {
        return $this->hasMany(NurseProfessionalQualification::class);
    }
}
