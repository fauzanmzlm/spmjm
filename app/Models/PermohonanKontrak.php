<?php

namespace App\Models;

use App\Enums\StatusPermohonan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class PermohonanKontrak extends Model
{
    use SoftDeletes;

    protected $table = 'permohonan_kontrak';

    protected $fillable = [
        'iklan_pengambilan_id',
        'jururawat_id',
        'fasiliti_dipohon_id',
        'tarikh_mohon',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tarikh_mohon' => 'datetime',
            'status' => StatusPermohonan::class,
        ];
    }

    public function iklanPengambilan(): BelongsTo
    {
        return $this->belongsTo(IklanPengambilan::class);
    }

    public function jururawat(): BelongsTo
    {
        return $this->belongsTo(Jururawat::class);
    }

    public function fasilitiDipohon(): BelongsTo
    {
        return $this->belongsTo(Fasiliti::class, 'fasiliti_dipohon_id');
    }

    public function dokumenPermohonan(): HasMany
    {
        return $this->hasMany(DokumenPermohonan::class);
    }

    public function semakanPermohonan(): HasMany
    {
        return $this->hasMany(SemakanPermohonan::class);
    }

    public function suratPengambilan(): HasOne
    {
        return $this->hasOne(SuratPengambilan::class);
    }

    public function rekodPerkhidmatan(): HasOne
    {
        return $this->hasOne(RekodPerkhidmatan::class);
    }
}
