<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Negeri extends Model
{
    protected $table = 'negeri';

    protected $fillable = [
        'kod',
        'nama',
    ];

    public function fasiliti(): HasMany
    {
        return $this->hasMany(Fasiliti::class);
    }
}
