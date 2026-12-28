<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A nurse leaving the service (retirement, resignation or dismissal), reported in BKJ-BOR-AHK 1 and Gain & Lost.
 * Deaths are recorded by the Meninggal Dunia module instead.
 */
class NurseSeparation extends Model
{
    /**
     * Separation reasons in the order of BKJ-BOR-AHK 1.
     *
     * @var array<string, string>
     */
    public const REASONS = [
        'bersara_wajib' => 'Bersara Wajib',
        'bersara_pilihan' => 'Bersara Pilihan',
        'bersara_kesihatan' => 'Bersara Sebab Kesihatan',
        'letak_jawatan' => 'Letak Jawatan',
        'dibuang_kerja' => 'Dibuang Kerja',
    ];

    /**
     * Reasons counted as retirement (Bersara) in Gain & Lost; the rest count as leaving (Berhenti).
     *
     * @var list<string>
     */
    public const RETIREMENT_REASONS = ['bersara_wajib', 'bersara_pilihan', 'bersara_kesihatan'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'effective_on' => 'date',
            'user_was_active' => 'boolean',
            'user_previous_roles' => 'array',
        ];
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(Nurse::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? $this->reason;
    }
}
