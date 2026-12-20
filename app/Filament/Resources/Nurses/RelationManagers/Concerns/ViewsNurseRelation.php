<?php

namespace App\Filament\Resources\Nurses\RelationManagers\Concerns;

use App\Models\Nurse;
use App\Support\AccessScope;
use Illuminate\Database\Eloquent\Model;

trait ViewsNurseRelation
{
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        if (! $ownerRecord instanceof Nurse) {
            return parent::canViewForRecord($ownerRecord, $pageClass);
        }

        return AccessScope::canViewNurse(auth()->user(), $ownerRecord);
    }
}
