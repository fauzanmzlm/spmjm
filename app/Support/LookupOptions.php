<?php

namespace App\Support;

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
}
