<?php

namespace App\Models;

use App\Enums\JenisLantikan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarisStatistik extends Model
{
    protected $table = 'baris_statistik';

    protected $fillable = [
        'serahan_statistik_id',
        'gred_jawatan_id',
        'jenis_lantikan',
        'bilangan',
    ];

    protected function casts(): array
    {
        return [
            'jenis_lantikan' => JenisLantikan::class,
        ];
    }

    public function serahanStatistik(): BelongsTo
    {
        return $this->belongsTo(SerahanStatistik::class);
    }

    public function gredJawatan(): BelongsTo
    {
        return $this->belongsTo(GredJawatan::class);
    }
}
