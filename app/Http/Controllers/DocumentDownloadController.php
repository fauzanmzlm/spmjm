<?php

namespace App\Http\Controllers;

use App\Models\NurseDocument;
use App\Support\AccessScope;
use App\Support\AuditLogger;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentDownloadController extends Controller
{
    public function __invoke(NurseDocument $document): StreamedResponse
    {
        abort_unless($document->nurse && AccessScope::canViewNurse(auth()->user(), $document->nurse), 403);

        $disk = Storage::disk(NurseDocument::DISK);

        abort_unless(filled($document->file_path) && $disk->exists($document->file_path), 404);

        AuditLogger::log('download', $document, meta: [
            'sensitive' => (bool) $document->documentType?->is_sensitive,
        ]);

        $name = $document->original_name ?: basename($document->file_path);

        return $disk->download($document->file_path, str_replace(['/', '\\'], '-', $name));
    }
}
