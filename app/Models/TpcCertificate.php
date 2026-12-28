<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\TpcCertificateFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One year in which a foreign nurse may practise at one facility. A renewal is a new certificate with the same number.
 */
class TpcCertificate extends Model
{
    /** @use HasFactory<TpcCertificateFactory> */
    use HasFactory;

    public const VALID = 'sah';

    public const UPCOMING = 'belum_bermula';

    public const EXPIRED = 'tamat';

    public const CANCELLED = 'dibatalkan';

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        self::VALID => 'Sah',
        self::UPCOMING => 'Belum bermula',
        self::EXPIRED => 'Tamat',
        self::CANCELLED => 'Dibatalkan',
    ];

    /**
     * Months before the end in which the facility is reminded and the certificate is marked as nearly over.
     */
    public const REMINDER_MONTHS = 2;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'expires_on' => 'date',
            'issued_on' => 'date',
            'cancelled_on' => 'date',
            'printed_at' => 'datetime',
            'reminded_at' => 'datetime',
        ];
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(TpcNurse::class, 'tpc_nurse_id');
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(TpcCertificateApplication::class, 'tpc_certificate_application_id');
    }

    /**
     * Not cancelled and not over yet, including a renewed certificate that has still to start.
     *
     * @param  Builder<TpcCertificate>  $query
     * @return Builder<TpcCertificate>
     */
    public function scopeInForce(Builder $query): Builder
    {
        return $query->whereNull('cancelled_on')->whereDate('expires_on', '>=', today());
    }

    /**
     * A certificate is still valid on its last day.
     */
    public function status(?CarbonInterface $on = null): string
    {
        $date = ($on ?? now())->toDateString();

        return match (true) {
            $this->cancelled_on !== null => self::CANCELLED,
            $date < $this->starts_on->toDateString() => self::UPCOMING,
            $date > $this->expires_on->toDateString() => self::EXPIRED,
            default => self::VALID,
        };
    }

    /**
     * Public page behind the code on the card. The random token cannot be guessed from the TPC number.
     */
    public function verificationUrl(): string
    {
        return url("/sahkan-tpc/{$this->verification_token}");
    }

    public function isExpiringSoon(): bool
    {
        return $this->status() === self::VALID
            && $this->expires_on->lessThanOrEqualTo(today()->addMonthsNoOverflow(self::REMINDER_MONTHS));
    }
}
