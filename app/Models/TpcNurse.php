<?php

namespace App\Models;

use Database\Factories\TpcNurseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A foreign nurse (JTWA) who holds or held a TPC. The TPC number belongs to the person and outlives every certificate.
 * Kept apart from the KKM nurse records, so the ministry's own statistics are unaffected.
 */
class TpcNurse extends Model
{
    /** @use HasFactory<TpcNurseFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'first_certified_on' => 'date',
        ];
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(TpcCertificate::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(TpcCertificateApplication::class);
    }

    /**
     * The certificate a renewal at this facility follows: the one in force that ends last, or else the last one issued.
     */
    public function certificateToRenew(Facility $facility): ?TpcCertificate
    {
        return $this->certificates()->forEmployment()->whereBelongsTo($facility)->inForce()->orderByDesc('expires_on')->first()
            ?? $this->certificates()->forEmployment()->whereBelongsTo($facility)->latest('id')->first();
    }

    /**
     * One spelling for every passport number, so "p 1234-567a" and "P1234567A" are the same person.
     */
    public static function passport(string $value): string
    {
        return (string) preg_replace('/[^A-Z0-9]/', '', mb_strtoupper($value));
    }

    /**
     * Passport numbers are only unique within the country that issued them.
     */
    public static function findByPassport(?string $passportNo, ?string $nationality): ?self
    {
        return self::query()->where('passport_no', $passportNo)->where('nationality', $nationality)->first();
    }
}
