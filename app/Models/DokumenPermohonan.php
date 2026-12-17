<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenPermohonan extends Model
{
    protected $table = 'dokumen_permohonan';

    protected $fillable = [
        'permohonan_kontrak_id',
        'jenis_dokumen',
        'nama_fail',
        'laluan',
    ];

    public function permohonanKontrak(): BelongsTo
    {
        return $this->belongsTo(PermohonanKontrak::class);
    }
}
