<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratPengambilan extends Model
{
    protected $table = 'surat_pengambilan';

    protected $fillable = [
        'permohonan_kontrak_id',
        'no_rujukan',
        'tajuk',
        'dijana_pada',
        'dicetak_pada',
        'dicetak_oleh',
    ];

    protected function casts(): array
    {
        return [
            'dijana_pada' => 'datetime',
            'dicetak_pada' => 'datetime',
        ];
    }

    public function permohonanKontrak(): BelongsTo
    {
        return $this->belongsTo(PermohonanKontrak::class);
    }

    public function pencetak(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicetak_oleh');
    }
}
