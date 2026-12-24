<?php

namespace App\Models;

use Database\Factories\NurseAcademicQualificationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NurseAcademicQualification extends Model
{
    /** @use HasFactory<NurseAcademicQualificationFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'qualified_at' => 'date',
        ];
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(Nurse::class);
    }

    public function academicQualification(): BelongsTo
    {
        return $this->belongsTo(AcademicQualification::class);
    }

    public function qualificationName(): string
    {
        return $this->academicQualification?->name
            ?: ($this->name ?: '-');
    }
}
