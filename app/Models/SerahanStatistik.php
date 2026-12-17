<?php

namespace App\Models;

use App\Enums\StatusSerahan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SerahanStatistik extends Model
{
    protected $table = 'serahan_statistik';

    protected $fillable = [
        'fasiliti_id',
        'tahun',
        'bulan',
        'status',
        'dihantar_oleh',
        'disahkan_oleh',
        'disahkan_pada',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusSerahan::class,
            'disahkan_pada' => 'datetime',
        ];
    }

    public function fasiliti(): BelongsTo
    {
        return $this->belongsTo(Fasiliti::class);
    }

    public function penghantar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dihantar_oleh');
    }

    public function pengesah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disahkan_oleh');
    }

    public function barisStatistik(): HasMany
    {
        return $this->hasMany(BarisStatistik::class);
    }
}
