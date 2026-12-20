<?php

namespace App\Http\Controllers;

use App\Support\AccessScope;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DeathTemplateController extends Controller
{
    public function __invoke(): StreamedResponse
    {
        abort_unless(AccessScope::canManageDeathRecords(auth()->user()), 403);

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['No. KP', 'Nama', 'Tarikh Meninggal', 'Keterangan']);
            fputcsv($handle, ['920303086543', 'Farah Idris', '2026-11-02', 'Contoh rekod kematian']);

            fclose($handle);
        }, 'templat-kematian.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
