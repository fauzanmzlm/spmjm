<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StatusPerkhidmatan extends Model
{
    protected $table = 'status_perkhidmatan';

    protected $fillable = [
        'kod',
        'nama',
    ];

    public function rekodPerkhidmatan(): HasMany
    {
        return $this->hasMany(RekodPerkhidmatan::class);
    }
}
