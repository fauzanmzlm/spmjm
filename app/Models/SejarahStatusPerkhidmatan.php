<?php

namespace App\Models;

use App\Enums\SumberSejarahStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SejarahStatusPerkhidmatan extends Model
{
    protected $table = 'sejarah_status_perkhidmatan';

    protected $fillable = [
        'rekod_perkhidmatan_id',
        'status_lama_id',
        'status_baharu_id',
        'sebab',
        'sumber',
        'direkod_oleh',
    ];

    protected function casts(): array
    {
        return [
            'sumber' => SumberSejarahStatus::class,
        ];
    }

    public function rekodPerkhidmatan(): BelongsTo
    {
        return $this->belongsTo(RekodPerkhidmatan::class);
    }

    public function statusLama(): BelongsTo
    {
        return $this->belongsTo(StatusPerkhidmatan::class, 'status_lama_id');
    }

    public function statusBaharu(): BelongsTo
    {
        return $this->belongsTo(StatusPerkhidmatan::class, 'status_baharu_id');
    }

    public function perekod(): BelongsTo
    {
        return $this->belongsTo(User::class, 'direkod_oleh');
    }
}
