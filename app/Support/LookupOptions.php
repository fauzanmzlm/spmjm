<?php

namespace App\Support;

use App\Models\MaritalStatus;
use App\Models\NurseStatus;
use App\Models\QualificationLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LookupOptions
{
    /**
     * @param  class-string<Model>  $modelClass
     * @return array<int, string>
     */
    public static function active(string $modelClass, ?int $currentId = null): array
    {
        return $modelClass::query()
            ->where(function (Builder $query) use ($currentId): void {
                $query->where('is_active', true);

                if ($currentId) {
                    $query->orWhereKey($currentId);
                }
            })
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public static function maritalStatuses(?int $currentId = null): array
    {
        return MaritalStatus::query()
            ->where(function (Builder $query) use ($currentId): void {
                $query->where('is_active', true);

                if ($currentId) {
                    $query->orWhereKey($currentId);
                }
            })
            ->orderBy('id')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public static function qualificationLevels(?int $currentId = null): array
    {
        return QualificationLevel::query()
            ->where(function (Builder $query) use ($currentId): void {
                $query->where('is_active', true);

                if ($currentId) {
                    $query->orWhereKey($currentId);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public static function nurseStatuses(?string $currentCode = null, bool $includeDeceased = false): array
    {
        return NurseStatus::query()
            ->where(function (Builder $query) use ($currentCode): void {
                $query->where('is_active', true);

                if (filled($currentCode)) {
                    $query->orWhere('code', $currentCode);
                }
            })
            ->when(! $includeDeceased, fn (Builder $query): Builder => $query->where('code', '!=', NurseStatusCatalog::MENINGGAL))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('name', 'code')
            ->all();
    }
}
