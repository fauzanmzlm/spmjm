<?php

namespace App\Models;

use Database\Factories\TpcQuotaApplicationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A facility's application for a foreign nurse (JTWA) quota: new (NK), renewal (RK) or additional (AK).
 */
class TpcQuotaApplication extends Model
{
    /** @use HasFactory<TpcQuotaApplicationFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    public const TYPES = [
        'NK' => 'Kuota Baharu JTWA',
        'RK' => 'Pembaharuan Kuota JTWA',
        'AK' => 'Penambahan Kuota JTWA',
    ];

    public const STATUS_DRAFT = 'draf';

    public const STATUS_REVIEW = 'menunggu_semakan';

    public const STATUS_INCOMPLETE = 'tidak_lengkap';

    public const STATUS_APPROVAL = 'menunggu_kelulusan';

    public const STATUS_DECIDED = 'diputuskan';

    public const STATUS_DONE = 'selesai';

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_REVIEW => 'Menunggu semakan',
        self::STATUS_INCOMPLETE => 'Tidak lengkap',
        self::STATUS_APPROVAL => 'Menunggu kelulusan',
        self::STATUS_DECIDED => 'Diputuskan',
        self::STATUS_DONE => 'Selesai',
    ];

    public const DECISION_APPROVED = 'lulus';

    public const DECISION_REJECTED = 'tidak_lulus';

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
            'legacy_expires_on' => 'date',
            'declaration_accepted' => 'boolean',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'letter_sent_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(TpcQuotaEvent::class);
    }

    /**
     * Folder on the private disk that holds this application's attachments and letter.
     */
    public function storageDirectory(): string
    {
        return "tpc/kuota/{$this->id}";
    }

    public function isApproved(): bool
    {
        return $this->decision === self::DECISION_APPROVED;
    }

    /**
     * The facility learns of a decision from the letter, so until it is sent they still see the application as waiting.
     */
    public function statusLabelFor(?User $user): string
    {
        $status = $this->status === self::STATUS_DECIDED && ($user?->isRole('fasiliti') ?? true)
            ? self::STATUS_APPROVAL
            : $this->status;

        return self::STATUSES[$status] ?? $status;
    }
}
