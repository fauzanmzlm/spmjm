<?php

namespace App\Models;

use App\Enums\JenisLantikan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RekodPerkhidmatan extends Model
{
    protected $table = 'rekod_perkhidmatan';

    protected $fillable = [
        'jururawat_id',
        'fasiliti_id',
        'gred_jawatan_id',
        'permohonan_kontrak_id',
        'jenis_lantikan',
        'tarikh_mula',
        'tarikh_tamat',
        'status_perkhidmatan_id',
        'dikemaskini_oleh',
    ];

    protected function casts(): array
    {
        return [
            'jenis_lantikan' => JenisLantikan::class,
            'tarikh_mula' => 'date',
            'tarikh_tamat' => 'date',
        ];
    }

    public function jururawat(): BelongsTo
    {
        return $this->belongsTo(Jururawat::class);
    }

    public function fasiliti(): BelongsTo
    {
        return $this->belongsTo(Fasiliti::class);
    }

    public function gredJawatan(): BelongsTo
    {
        return $this->belongsTo(GredJawatan::class);
    }

    public function permohonanKontrak(): BelongsTo
    {
        return $this->belongsTo(PermohonanKontrak::class);
    }

    public function statusPerkhidmatan(): BelongsTo
    {
        return $this->belongsTo(StatusPerkhidmatan::class);
    }

    public function pengemaskini(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikemaskini_oleh');
    }

    public function sejarahStatus(): HasMany
    {
        return $this->hasMany(SejarahStatusPerkhidmatan::class);
    }
}
