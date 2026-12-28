<?php

namespace App\Models;

use Database\Factories\FacilityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Facility extends Model
{
    /** @use HasFactory<FacilityFactory> */
    use HasFactory;

    /**
     * @var array<string, string>
     */
    public const TYPES = [
        'jkn' => 'Jabatan Kesihatan Negeri (JKN)',
        'hospital' => 'Hospital',
        'pkd' => 'Pejabat Kesihatan Daerah (PKD)',
        'klinik_kesihatan' => 'Klinik Kesihatan',
        'institusi' => 'Institusi',
        'institusi_pengajian' => 'Institusi Pengajian (IPTA/IPTS)',
    ];

    /**
     * Only KKM facilities are counted in the AHK returns; the others exist to apply for foreign nurse quotas.
     *
     * @var array<string, string>
     */
    public const OWNERSHIPS = [
        'kkm' => 'KKM',
        'swasta' => 'Swasta',
        'awam_bukan_kkm' => 'Awam bukan KKM',
    ];

    /**
     * Sectors follow the U/P/K columns of the BKJ-BOR-AHK 2 return.
     *
     * @var array<string, string>
     */
    public const SECTORS = [
        'pengurusan' => 'Pengurusan JKN (U)',
        'perubatan' => 'Perubatan (P)',
        'kesihatan_awam' => 'Kesihatan Awam (K)',
    ];

    /**
     * @var array<string, string>
     */
    public const HOSPITAL_CATEGORIES = [
        'pakar_major' => 'Pakar Major',
        'pakar_minor' => 'Pakar Minor',
        'tiada_pakar' => 'Tiada Pakar',
        'hospital_negeri' => 'Hospital Negeri',
        'institusi' => 'Institusi',
    ];

    /**
     * @var array<string, string>
     */
    public const DEFAULT_SECTOR_BY_TYPE = [
        'jkn' => 'pengurusan',
        'hospital' => 'perubatan',
        'pkd' => 'kesihatan_awam',
        'klinik_kesihatan' => 'kesihatan_awam',
        'institusi' => 'perubatan',
    ];

    protected $guarded = [];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'ownership' => 'kkm',
    ];

    /**
     * The U/P/K sector, hospital category and parent describe the KKM hierarchy, so other facilities have none.
     */
    protected static function booted(): void
    {
        static::saving(function (Facility $facility): void {
            if (filled($facility->ownership) && ! $facility->isKkm()) {
                $facility->sector = null;
                $facility->hospital_category = null;
                $facility->parent_id = null;
            }
        });
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function wards(): HasMany
    {
        return $this->hasMany(Ward::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function nurses(): HasMany
    {
        return $this->hasMany(Nurse::class);
    }

    public function quotaApplications(): HasMany
    {
        return $this->hasMany(TpcQuotaApplication::class);
    }

    public function quotas(): HasMany
    {
        return $this->hasMany(TpcQuota::class);
    }

    public function certificateApplications(): HasMany
    {
        return $this->hasMany(TpcCertificateApplication::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(TpcCertificate::class);
    }

    /**
     * Quota and certificate records must keep the facility they were made for.
     */
    public function hasTpcRecords(): bool
    {
        return $this->quotaApplications()->exists()
            || $this->quotas()->exists()
            || $this->certificateApplications()->exists()
            || $this->certificates()->exists();
    }

    /**
     * @param  Builder<Facility>  $query
     * @return Builder<Facility>
     */
    public function scopeKkm(Builder $query): Builder
    {
        return $query->where('ownership', 'kkm');
    }

    /**
     * Active facilities that may apply for a foreign nurse quota, matching quotaForm().
     *
     * @param  Builder<Facility>  $query
     * @return Builder<Facility>
     */
    public function scopeQuotaApplicants(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(fn (Builder $applicant): Builder => $applicant
                ->where(fn (Builder $employer): Builder => $employer->where('ownership', 'swasta')->where('type', 'hospital'))
                ->orWhere(fn (Builder $institution): Builder => $institution->where('ownership', '!=', 'kkm')->where('type', 'institusi_pengajian')));
    }

    public function isKkm(): bool
    {
        return $this->ownership === 'kkm';
    }

    /**
     * Quota application form for this facility: GLO-1 for private hospitals, GLO-2 for IPTA/IPTS, none for the rest.
     */
    public function quotaForm(): ?string
    {
        return match (true) {
            $this->ownership === 'swasta' && $this->type === 'hospital' => 'GLO-1',
            ! $this->isKkm() && $this->type === 'institusi_pengajian' => 'GLO-2',
            default => null,
        };
    }

    /**
     * IDs of this facility and every facility below it (e.g. a PKD and its clinics).
     *
     * @return list<int>
     */
    public static function selfAndDescendantIds(int $facilityId): array
    {
        $ids = [$facilityId];
        $frontier = [$facilityId];

        while ($frontier !== []) {
            $frontier = self::query()
                ->whereIn('parent_id', $frontier)
                ->whereNotIn('id', $ids)
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->all();

            $ids = [...$ids, ...$frontier];
        }

        return $ids;
    }

    public static function typeLabel(?string $type): string
    {
        return self::TYPES[$type] ?? '-';
    }

    public static function ownershipLabel(?string $ownership): string
    {
        return self::OWNERSHIPS[$ownership] ?? '-';
    }

    public static function sectorLabel(?string $sector): string
    {
        return self::SECTORS[$sector] ?? '-';
    }

    public static function hospitalCategoryLabel(?string $category): string
    {
        return self::HOSPITAL_CATEGORIES[$category] ?? '-';
    }
}
