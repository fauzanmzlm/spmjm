<?php

namespace App\Models;

use App\Enums\KeputusanSemakan;
use App\Enums\LapisanSemakan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SemakanPermohonan extends Model
{
    protected $table = 'semakan_permohonan';

    protected $fillable = [
        'permohonan_kontrak_id',
        'lapisan',
        'keputusan',
        'catatan',
        'disemak_oleh',
        'disemak_pada',
    ];

    protected function casts(): array
    {
        return [
            'lapisan' => LapisanSemakan::class,
            'keputusan' => KeputusanSemakan::class,
            'disemak_pada' => 'datetime',
        ];
    }

    public function permohonanKontrak(): BelongsTo
    {
        return $this->belongsTo(PermohonanKontrak::class);
    }

    public function penyemak(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disemak_oleh');
    }
}
