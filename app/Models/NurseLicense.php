<?php

namespace App\Models;

use Database\Factories\NurseLicenseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NurseLicense extends Model
{
    /** @use HasFactory<NurseLicenseFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'aktif';

    public const STATUS_EXPIRED = 'luput';

    public const STATUS_SUSPENDED = 'digantung';

    public const STATUS_CANCELLED = 'dibatalkan';

    public const STATUSES = [
        self::STATUS_ACTIVE => 'Aktif',
        self::STATUS_EXPIRED => 'Luput',
        self::STATUS_SUSPENDED => 'Digantung',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    /**
     * What staff may set on a licence that was issued through an application.
     *
     * @var array<string, string>
     */
    public const ISSUED_STATUSES = [
        self::STATUS_ACTIVE => self::STATUSES[self::STATUS_ACTIVE],
        self::STATUS_SUSPENDED => self::STATUSES[self::STATUS_SUSPENDED],
    ];

    /**
     * Licences that keep a name on the board's register: a nurse holds either one, so each can replace the other.
     *
     * @var list<string>
     */
    public const REGISTER_CODES = ['APC', 'RON'];

    /**
     * What a licence is worth today, besides being suspended or cancelled.
     */
    public const VALID = 'sah';

    public const UPCOMING = 'belum_bermula';

    public const ENDED = 'tamat';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'starts_at' => 'date',
            'expires_at' => 'date',
            'cancelled_on' => 'date',
            'year' => 'integer',
            'cpd_points' => 'integer',
            'metadata_json' => 'array',
        ];
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(Nurse::class);
    }

    public function licenseType(): BelongsTo
    {
        return $this->belongsTo(LicenseType::class);
    }

    /**
     * The workplace an APC was issued for. Older records only name it.
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    /**
     * The application this licence was issued for. Licences recorded by HR have none.
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(RegistrationApplication::class, 'registration_application_id');
    }

    public function apcType(): BelongsTo
    {
        return $this->belongsTo(ApcType::class);
    }

    public function alertLogs(): HasMany
    {
        return $this->hasMany(LicenseAlertLog::class);
    }

    /**
     * Licences recorded before start dates were kept count as started.
     */
    public function hasStarted(): bool
    {
        return $this->starts_at === null || $this->starts_at->lte(now());
    }

    public function isIssued(): bool
    {
        return $this->registration_application_id !== null;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function coversYear(int $year): bool
    {
        $from = $this->starts_at->year ?? $this->year ?? $this->expires_at?->year;
        $to = $this->expires_at->year ?? $this->year;

        return $from !== null && $to !== null && $year >= $from && $year <= $to;
    }

    /**
     * Whether a later licence takes over from this one, so its expiry needs no attention.
     */
    public function isReplaced(): bool
    {
        return $this->expires_at !== null && (bool) $this->nurse?->licenses->contains(
            fn (NurseLicense $license): bool => ($license->license_type_id === $this->license_type_id || ($license->isOnRegister() && $this->isOnRegister()))
                && ! $license->isCancelled()
                && (bool) $license->expires_at?->gt($this->expires_at),
        );
    }

    private function isOnRegister(): bool
    {
        return in_array($this->licenseType?->code, self::REGISTER_CODES, true);
    }

    /**
     * The same rule as isReplaced(), for queries.
     *
     * @param  Builder<NurseLicense>  $query
     * @return Builder<NurseLicense>
     */
    public function scopeNotReplaced(Builder $query): Builder
    {
        $onRegister = LicenseType::query()->whereIn('code', self::REGISTER_CODES)->select('id');

        return $query->whereNotExists(fn ($later) => $later
            ->from('nurse_licenses', 'later')
            ->whereColumn('later.nurse_id', 'nurse_licenses.nurse_id')
            ->where(fn ($type) => $type
                ->whereColumn('later.license_type_id', 'nurse_licenses.license_type_id')
                ->orWhere(fn ($register) => $register
                    ->whereIn('later.license_type_id', $onRegister)
                    ->whereIn('nurse_licenses.license_type_id', $onRegister)))
            ->where('later.status', '!=', self::STATUS_CANCELLED)
            ->whereColumn('later.expires_at', '>', 'nurse_licenses.expires_at'));
    }

    /**
     * Whether the licence is valid today, and if not, why.
     */
    public function validity(): string
    {
        return match (true) {
            in_array($this->status, [self::STATUS_CANCELLED, self::STATUS_SUSPENDED], true) => $this->status,
            $this->status !== self::STATUS_ACTIVE, (bool) $this->expires_at?->lt(today()) => self::ENDED,
            ! $this->hasStarted() => self::UPCOMING,
            default => self::VALID,
        };
    }

    /**
     * Public page behind the code on an APC. The certificate may be printed, so it carries the public address and not
     * the one the registrar happened to use.
     */
    public function verificationUrl(): string
    {
        return rtrim(config('app.url'), '/').route('apc.verify', $this->verification_token, absolute: false);
    }

    public function daysUntilExpiry(): ?int
    {
        return $this->expires_at?->startOfDay()->diffInDays(now()->startOfDay(), false) * -1;
    }
}
