<?php

namespace App\Support;

class IdentityNumber
{
    public static function normalize(?string $value): string
    {
        $trimmed = trim((string) $value);

        return preg_replace('/[\s-]+/', '', $trimmed) ?: $trimmed;
    }

    public static function isMalaysianIc(string $value): bool
    {
        return preg_match('/^\d{12}$/', self::normalize($value)) === 1;
    }
}
