<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\TpcCertificateFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;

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
            'is_elective' => 'boolean',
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

    public function placeOfPractice(): string
    {
        return $this->workplace ?? $this->facility->name;
    }

    /**
     * Certificates to work, leaving out those for an elective placement.
     *
     * @param  Builder<TpcCertificate>  $query
     * @return Builder<TpcCertificate>
     */
    public function scopeForEmployment(Builder $query): Builder
    {
        return $query->where('is_elective', false);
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
     * Leaves out a certificate that is over once the same facility has a later one for the nurse. An
     * elective one does not replace a certificate to work, which can still be renewed.
     *
     * @param  Builder<TpcCertificate>  $query
     * @return Builder<TpcCertificate>
     */
    public function scopeNotReplaced(Builder $query): Builder
    {
        return $query->where(fn (Builder $shown): Builder => $shown
            ->where(fn (Builder $running): Builder => $running->inForce())
            ->orWhereNotExists(fn (QueryBuilder $later): QueryBuilder => $later
                ->from('tpc_certificates as later')
                ->whereColumn('later.tpc_nurse_id', 'tpc_certificates.tpc_nurse_id')
                ->whereColumn('later.facility_id', 'tpc_certificates.facility_id')
                ->whereColumn('later.is_elective', '<=', 'tpc_certificates.is_elective')
                ->whereColumn('later.id', '>', 'tpc_certificates.id')));
    }

    /**
     * What ends soonest first, then the certificates that are already over.
     *
     * @param  Builder<TpcCertificate>  $query
     * @return Builder<TpcCertificate>
     */
    public function scopeSoonestFirst(Builder $query): Builder
    {
        return $query
            ->orderByRaw('case when cancelled_on is null and expires_on >= ? then 0 else 1 end', [today()->toDateString()])
            ->orderBy('expires_on')
            ->orderBy('id');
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
     * Public page behind the code on the card. The random token cannot be guessed from the TPC number. The card is printed
     * for good, so it carries the public address and not the one the registrar happened to use.
     */
    public function verificationUrl(): string
    {
        return rtrim(config('app.url'), '/').route('tpc.verify', $this->verification_token, absolute: false);
    }

    public function statusLabel(): string
    {
        return $this->isExpiringSoon() ? 'Hampir tamat' : self::STATUSES[$this->status()];
    }

    public function statusColor(): string
    {
        return match (true) {
            $this->isExpiringSoon() => 'warning',
            $this->status() === self::VALID => 'success',
            $this->status() === self::UPCOMING => 'info',
            $this->status() === self::CANCELLED => 'danger',
            default => 'gray',
        };
    }

    public function isExpiringSoon(): bool
    {
        return ! $this->is_elective
            && $this->status() === self::VALID
            && $this->expires_on->lessThanOrEqualTo(today()->addMonthsNoOverflow(self::REMINDER_MONTHS));
    }
}
