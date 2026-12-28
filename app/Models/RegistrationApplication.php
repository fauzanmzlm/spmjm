<?php

namespace App\Models;

use App\Support\Payable;
use Database\Factories\RegistrationApplicationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A nurse's application to the nursing board. What each kind asks for, checks and issues is up to its ApplicationKind.
 */
class RegistrationApplication extends Model implements Payable
{
    /** @use HasFactory<RegistrationApplicationFactory> */
    use HasFactory;

    /**
     * Kinds, coded as in the BRS (BF-JR-PA-NA and BF-JR-PA-NR).
     *
     * @var array<string, string>
     */
    public const KINDS = [
        'NA' => 'Permohonan APC',
        'NR' => 'Permohonan RON',
    ];

    public const STATUS_DRAFT = 'draf';

    public const STATUS_REVIEW = 'menunggu_semakan';

    public const STATUS_INCOMPLETE = 'tidak_lengkap';

    public const STATUS_PAYMENT = 'menunggu_bayaran';

    public const STATUS_APPROVAL = 'menunggu_kelulusan';

    public const STATUS_DONE = 'selesai';

    public const STATUS_REJECTED = 'ditolak';

    public const STATUS_CLOSED = 'ditutup';

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_REVIEW => 'Menunggu semakan',
        self::STATUS_INCOMPLETE => 'Perlu dibetulkan',
        self::STATUS_PAYMENT => 'Menunggu bayaran',
        self::STATUS_APPROVAL => 'Menunggu kelulusan',
        self::STATUS_DONE => 'Selesai',
        self::STATUS_REJECTED => 'Ditolak',
        self::STATUS_CLOSED => 'Ditutup',
    ];

    /**
     * @var list<string>
     */
    public const ENDED = [self::STATUS_DONE, self::STATUS_REJECTED, self::STATUS_CLOSED];

    protected $guarded = [];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => self::STATUS_DRAFT,
        'years' => 1,
        'declaration_accepted' => false,
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'years' => 'integer',
            'form_data' => 'array',
            'attachments' => 'array',
            'attachment_names' => 'array',
            'declaration_accepted' => 'boolean',
            'review_data' => 'array',
            'reviewed_at' => 'datetime',
            'decided_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(Nurse::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function apcType(): BelongsTo
    {
        return $this->belongsTo(ApcType::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(RegistrationEvent::class);
    }

    public function license(): HasOne
    {
        return $this->hasOne(NurseLicense::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    /**
     * @return array<string, string>
     */
    public function billDetails(): array
    {
        return [
            'No. rujukan' => (string) $this->reference_no,
            'Permohonan' => self::KINDS[$this->kind],
            'Pembayar' => (string) $this->nurse_name,
            'No. Pendaftaran LJM' => (string) $this->ljm_no,
        ];
    }

    /**
     * Submitted and not finished. A nurse has at most one of these.
     *
     * @param  Builder<RegistrationApplication>  $query
     * @return Builder<RegistrationApplication>
     */
    public function scopeRunning(Builder $query): Builder
    {
        return $query->whereNotIn('status', [self::STATUS_DRAFT, ...self::ENDED]);
    }

    public function isPaid(): bool
    {
        return $this->payments()->whereNotNull('paid_at')->exists();
    }

    /**
     * Folder on the private disk that holds this application's attachments and issued document.
     */
    public function storageDirectory(): string
    {
        return "pendaftaran/{$this->id}";
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_REVIEW, self::STATUS_APPROVAL => 'info',
            self::STATUS_PAYMENT, self::STATUS_INCOMPLETE => 'warning',
            self::STATUS_DONE => 'success',
            self::STATUS_REJECTED => 'danger',
            default => 'gray',
        };
    }
}
