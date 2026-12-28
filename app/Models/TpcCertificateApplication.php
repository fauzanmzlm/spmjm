<?php

namespace App\Models;

use App\Support\Payable;
use Database\Factories\TpcCertificateApplicationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A facility's application for one foreign nurse's TPC certificate: new (NT) or renewal (RT).
 */
class TpcCertificateApplication extends Model implements Payable
{
    /** @use HasFactory<TpcCertificateApplicationFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    public const TYPES = [
        'NT' => 'Pendaftaran Baharu TPC',
        'RT' => 'Pembaharuan TPC',
        'ET' => 'Pendaftaran Elektif TPC',
    ];

    public const STATUS_DRAFT = 'draf';

    public const STATUS_PROCESSING_FEE = 'menunggu_bayaran_proses';

    public const STATUS_REVIEW = 'menunggu_semakan';

    public const STATUS_INCOMPLETE = 'tidak_lengkap';

    public const STATUS_CERTIFICATE_FEE = 'menunggu_bayaran_sijil';

    public const STATUS_GENERATION = 'menunggu_sijil';

    public const STATUS_APPROVAL = 'menunggu_pengesahan';

    public const STATUS_DONE = 'selesai';

    public const STATUS_REJECTED = 'tidak_disahkan';

    public const STATUS_CLOSED = 'ditutup';

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_PROCESSING_FEE => 'Menunggu bayaran RM50',
        self::STATUS_REVIEW => 'Menunggu semakan',
        self::STATUS_INCOMPLETE => 'Tidak lengkap',
        self::STATUS_CERTIFICATE_FEE => 'Menunggu bayaran RM70',
        self::STATUS_GENERATION => 'Menunggu sijil dijana',
        self::STATUS_APPROVAL => 'Menunggu pengesahan',
        self::STATUS_DONE => 'Selesai',
        self::STATUS_REJECTED => 'Tidak disahkan',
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
        'declaration_accepted' => false,
    ];

    protected function casts(): array
    {
        return [
            'form_data' => 'array',
            'attachments' => 'array',
            'attachment_names' => 'array',
            'review_data' => 'array',
            'review_attachments' => 'array',
            'review_attachment_names' => 'array',
            'legacy_expires_on' => 'date',
            'legacy_first_certified_on' => 'date',
            'declaration_accepted' => 'boolean',
            'decided_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(TpcNurse::class, 'tpc_nurse_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(TpcCertificateEvent::class);
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(TpcCertificate::class);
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
            'Permohonan' => self::TYPES[$this->type],
            'Jururawat' => (string) $this->nurse_name,
            'Pembayar' => $this->facility->name,
        ];
    }

    /**
     * Submitted and not finished. These hold a place in the quota and keep the nurse from being applied for again.
     *
     * @param  Builder<TpcCertificateApplication>  $query
     * @return Builder<TpcCertificateApplication>
     */
    public function scopeRunning(Builder $query): Builder
    {
        return $query->whereNotIn('status', [self::STATUS_DRAFT, ...self::ENDED]);
    }

    /**
     * A placement for training rather than employment, which takes no place in the quota.
     */
    public function isElective(): bool
    {
        return $this->type === 'ET';
    }

    /**
     * Whether the home board has to confirm the nurse. For a renewal it already did.
     */
    public function needsReview(): bool
    {
        return $this->type !== 'RT';
    }

    /**
     * Where the nurse will practise. An elective nurse is placed by the applicant, often somewhere else.
     */
    public function placeOfPractice(): string
    {
        return $this->isElective() ? (string) ($this->form_data['tempat_penempatan'] ?? '') : $this->facility->name;
    }

    /**
     * Folder on the private disk that holds this application's attachments, card and letter.
     */
    public function storageDirectory(): string
    {
        return "tpc/sijil/{$this->id}";
    }

    /**
     * Folder for what the TPC unit receives from the home board, which the facility may not open.
     */
    public function reviewDirectory(): string
    {
        return "{$this->storageDirectory()}/semakan";
    }

    /**
     * A renewal of a certificate issued before this system existed, so the facility gives its details. The nurse goes
     * on record once the renewal is approved.
     */
    public function usesLegacyCertificate(): bool
    {
        return $this->type === 'RT' && ($this->tpc_nurse_id === null || $this->legacy_tpc_no !== null);
    }

    /**
     * The number this nurse already has, or null when the registrar's approval will give a new one.
     */
    public function knownTpcNo(): ?string
    {
        return $this->nurse?->tpc_no
            ?? $this->legacy_tpc_no
            ?? TpcNurse::findByPassport($this->passport_no, $this->nationality)?->tpc_no;
    }

    /**
     * The TPC unit's reason for sending the application back, while the facility is correcting it.
     */
    public function lastReturn(): ?TpcCertificateEvent
    {
        return $this->status === self::STATUS_INCOMPLETE
            ? $this->events()->where('step', '04')->whereNotNull('note')->latest('id')->first()
            : null;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_REVIEW, self::STATUS_GENERATION, self::STATUS_APPROVAL => 'info',
            self::STATUS_PROCESSING_FEE, self::STATUS_CERTIFICATE_FEE, self::STATUS_INCOMPLETE => 'warning',
            self::STATUS_DONE => 'success',
            self::STATUS_REJECTED => 'danger',
            default => 'gray',
        };
    }
}
