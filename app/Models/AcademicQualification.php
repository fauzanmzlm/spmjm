<?php

namespace App\Models;

use Database\Factories\AcademicQualificationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicQualification extends Model
{
    /** @use HasFactory<AcademicQualificationFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function nurseAcademicQualifications(): HasMany
    {
        return $this->hasMany(NurseAcademicQualification::class);
    }
}
