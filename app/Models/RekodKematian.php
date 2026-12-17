<?php

namespace App\Models;

use App\Enums\StatusPadanan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekodKematian extends Model
{
    protected $table = 'rekod_kematian';

    protected $fillable = [
        'jururawat_id',
        'tarikh_kematian',
        'no_rujukan_jpn',
        'diterima_pada',
        'padanan',
    ];

    protected function casts(): array
    {
        return [
            'tarikh_kematian' => 'date',
            'diterima_pada' => 'datetime',
            'padanan' => StatusPadanan::class,
        ];
    }

    public function jururawat(): BelongsTo
    {
        return $this->belongsTo(Jururawat::class);
    }
}
