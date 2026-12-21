<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A state's monthly AHK return to KKM: a frozen snapshot of every report, prepared and submitted by two JKN officers.
 */
class StatisticsReturn extends Model
{
    public const STATUS_DRAFT = 'draf';

    public const STATUS_SUBMITTED = 'dihantar';

    public const STATUS_RETURNED = 'dikembalikan';

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_DRAFT => 'Draf (menunggu pengesahan)',
        self::STATUS_SUBMITTED => 'Dihantar ke KKM',
        self::STATUS_RETURNED => 'Dikembalikan oleh KKM',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'generated_at' => 'datetime',
            'submitted_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function returner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    public function isEditable(): bool
    {
        return $this->status !== self::STATUS_SUBMITTED;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
