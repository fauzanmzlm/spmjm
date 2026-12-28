<?php

namespace App\Support;

use App\Models\DocumentChecklist;
use App\Models\Nurse;
use App\Models\NurseDocument;

class Completeness
{
    public static function requiredItems(Nurse $nurse): array
    {
        $nurse->loadMissing(['grade', 'licenses.licenseType']);
        $licenseTypeId = LicenseRules::currentLicense($nurse)?->license_type_id;

        return DocumentChecklist::query()
            ->with(['documentType', 'licenseType'])
            ->where('is_required', true)
            ->where(function ($query) use ($nurse) {
                $query->whereNull('grade_id')->orWhere('grade_id', $nurse->grade_id);
            })
            ->where(function ($query) use ($nurse) {
                $query->whereNull('category')->orWhere('category', $nurse->category);
            })
            ->where(function ($query) use ($licenseTypeId) {
                $query->whereNull('license_type_id');

                if ($licenseTypeId) {
                    $query->orWhere('license_type_id', $licenseTypeId);
                }
            })
            ->get()
            ->filter(function (DocumentChecklist $item) use ($nurse) {
                if ($nurse->requires_tpc && $item->licenseType?->code === 'APC') {
                    return false;
                }

                if (! $nurse->requires_tpc && $item->licenseType?->code === 'TPC') {
                    return false;
                }

                return true;
            })
            ->values()
            ->all();
    }

    public static function missing(Nurse $nurse): array
    {
        $nurse->loadMissing(['documents.documentType']);
        $missing = [];

        foreach (self::requiredItems($nurse) as $item) {
            $document = $nurse->documents
                ->first(fn (NurseDocument $document): bool => (int) $document->document_type_id === (int) $item->document_type_id);

            if (! $document || $document->verification_status !== 'verified' || $document->isExpired() || ! $document->file_path) {
                $missing[] = $item->documentType?->name ?? 'Dokumen';
            }
        }

        $license = LicenseRules::currentLicense($nurse);
        if (! $license || ! $license->hasStarted() || $license->expires_at?->lt(now()->startOfDay())) {
            $missing[] = $nurse->requires_tpc ? 'TPC sah' : 'APC sah';
        }

        return array_values(array_unique($missing));
    }

    public static function score(Nurse $nurse): int
    {
        $required = count(self::requiredItems($nurse)) + 1;
        $missing = count(self::missing($nurse));

        if ($required === 0) {
            return 100;
        }

        return (int) max(0, min(100, round((($required - $missing) / $required) * 100)));
    }
}
