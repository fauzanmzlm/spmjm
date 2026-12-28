<?php

namespace App\Filament\Resources\TpcCertificates\Pages;

use App\Filament\Resources\TpcCertificates\TpcCertificateResource;
use App\Support\Tpc\CertificateSlots;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListTpcCertificates extends ListRecords
{
    protected static string $resource = TpcCertificateResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function getSubheading(): string|Htmlable|null
    {
        return CertificateSlots::noticeFor(auth()->user());
    }
}
