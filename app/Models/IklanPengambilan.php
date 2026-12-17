<?php

namespace App\Models;

use App\Enums\StatusIklan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class IklanPengambilan extends Model
{
    use SoftDeletes;

    protected $table = 'iklan_pengambilan';

    protected $fillable = [
        'rujukan',
        'tajuk',
        'fasiliti_id',
        'gred_jawatan_id',
        'kuota',
        'tarikh_buka',
        'tarikh_tutup',
        'pra_syarat',
        'status',
        'dicipta_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tarikh_buka' => 'date',
            'tarikh_tutup' => 'date',
            'status' => StatusIklan::class,
        ];
    }

    public function fasiliti(): BelongsTo
    {
        return $this->belongsTo(Fasiliti::class);
    }

    public function gredJawatan(): BelongsTo
    {
        return $this->belongsTo(GredJawatan::class);
    }

    public function pencipta(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicipta_oleh');
    }

    public function permohonanKontrak(): HasMany
    {
        return $this->hasMany(PermohonanKontrak::class);
    }
}
