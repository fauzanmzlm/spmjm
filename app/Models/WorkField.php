<?php

namespace App\Models;

use Database\Factories\WorkFieldFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkField extends Model
{
    /** @use HasFactory<WorkFieldFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function workExperiences(): HasMany
    {
        return $this->hasMany(NurseWorkExperience::class);
    }
}
