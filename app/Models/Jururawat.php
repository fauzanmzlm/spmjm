<?php

namespace App\Models;

use App\Enums\Jantina;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Jururawat extends Model
{
    use SoftDeletes;

    protected $table = 'jururawat';

    protected $fillable = [
        'pengguna_id',
        'no_kad_pengenalan',
        'nama',
        'tarikh_lahir',
        'jantina',
        'warganegara',
        'no_pendaftaran',
        'emel',
        'telefon',
    ];

    protected function casts(): array
    {
        return [
            'tarikh_lahir' => 'date',
            'jantina' => Jantina::class,
            'warganegara' => 'boolean',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function permohonanKontrak(): HasMany
    {
        return $this->hasMany(PermohonanKontrak::class);
    }

    public function rekodPerkhidmatan(): HasMany
    {
        return $this->hasMany(RekodPerkhidmatan::class);
    }

    public function rekodKematian(): HasOne
    {
        return $this->hasOne(RekodKematian::class);
    }
}
