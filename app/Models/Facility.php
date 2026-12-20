<?php

namespace App\Models;

use Database\Factories\FacilityFactory;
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

    public static function sectorLabel(?string $sector): string
    {
        return self::SECTORS[$sector] ?? '-';
    }

    public static function hospitalCategoryLabel(?string $category): string
    {
        return self::HOSPITAL_CATEGORIES[$category] ?? '-';
    }
}
