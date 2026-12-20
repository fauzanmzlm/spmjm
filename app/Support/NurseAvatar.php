<?php

namespace App\Support;

use App\Models\Nurse;
use Illuminate\Support\Facades\Storage;
use Laravolt\Avatar\Facade as Avatar;

class NurseAvatar
{
    public static function url(Nurse $nurse): string
    {
        if (filled($nurse->photo_path)) {
            return Storage::disk('public')->url($nurse->photo_path);
        }

        return Avatar::create((string) $nurse->name)->toBase64();
    }
}
