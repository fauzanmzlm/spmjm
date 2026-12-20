<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NurseQualification extends Model
{
    public const KIND_PENDIDIKAN = 'pendidikan';

    public const KIND_AKADEMIK = 'akademik';

    public const KIND_IKHTISAS = 'ikhtisas';

    public const KIND_POS_BASIK = 'pos_basik';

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

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }

    public function academicQualification(): BelongsTo
    {
        return $this->belongsTo(AcademicQualification::class);
    }

    public function qualificationLevel(): BelongsTo
    {
        return $this->belongsTo(QualificationLevel::class);
    }

    public function qualificationName(): string
    {
        return $this->academicQualification?->name
            ?: $this->qualificationLevel?->name
            ?: ($this->name ?: '-');
    }
}
