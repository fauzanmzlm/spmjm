<?php

namespace App\Models;

use App\Enums\JenisFasiliti;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fasiliti extends Model
{
    protected $table = 'fasiliti';

    protected $fillable = [
        'negeri_id',
        'kod',
        'nama',
        'jenis',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => JenisFasiliti::class,
        ];
    }

    public function negeri(): BelongsTo
    {
        return $this->belongsTo(Negeri::class);
    }

    public function pengguna(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function rekodPerkhidmatan(): HasMany
    {
        return $this->hasMany(RekodPerkhidmatan::class);
    }

    public function serahanStatistik(): HasMany
    {
        return $this->hasMany(SerahanStatistik::class);
    }
}
