<?php

namespace App\Filament\Resources\TpcCertificates\Tables;

use Illuminate\Support\HtmlString;

/**
 * Text shown under a list's first column on a phone only, where its own column would push the status off the screen.
 */
class PhoneLine
{
    public static function make(?string $text): ?HtmlString
    {
        return filled($text) ? new HtmlString('<span class="block whitespace-normal md:hidden">'.e($text).'</span>') : null;
    }
}
