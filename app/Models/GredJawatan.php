<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GredJawatan extends Model
{
    protected $table = 'gred_jawatan';

    protected $fillable = [
        'kod',
        'nama',
    ];

    public function iklanPengambilan(): HasMany
    {
        return $this->hasMany(IklanPengambilan::class);
    }

    public function rekodPerkhidmatan(): HasMany
    {
        return $this->hasMany(RekodPerkhidmatan::class);
    }
}
