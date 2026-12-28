<?php

namespace App\Http\Controllers;

use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Support\AuditLogger;
use App\Support\Tpc\QuotaAccess;
use App\Support\Tpc\QuotaLetter;
use App\Support\Tpc\QuotaPeriods;
use App\Support\Tpc\QuotaWorkflow;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Quota attachments and letters live on the private disk, so every download is checked and audited here.
 */
class TpcQuotaFileController extends Controller
{
    public function attachment(TpcQuotaApplication $application, string $kind, int $index): StreamedResponse
    {
        abort_unless(QuotaAccess::canView(auth()->user(), $application), 403);

        $path = $application->attachments[$kind][$index] ?? null;

        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        AuditLogger::log('download', $application, meta: ['lampiran' => $kind]);

        $originalName = $application->attachment_names[$kind][$path] ?? basename($path);

        return Storage::disk('local')->download($path, str_replace(['/', '\\'], '-', $originalName));
    }

    /**
     * The sent letter is served as it was frozen. Before that, the ministry sees it generated from the current record.
     */
    public function letter(TpcQuotaApplication $application): Response|StreamedResponse
    {
        $user = auth()->user();
        $isSent = $application->status === TpcQuotaApplication::STATUS_DONE;

        abort_unless(QuotaAccess::canView($user, $application) && ($isSent || ! $user->isRole('fasiliti')), 403);

        if (! $isSent) {
            return $this->unsentLetter($application);
        }

        abort_unless(filled($application->letter_path) && Storage::disk('local')->exists($application->letter_path), 404);

        if (QuotaWorkflow::canMarkReceived($user, $application)) {
            QuotaWorkflow::markReceived($user, $application);
        }

        AuditLogger::log('download', $application, meta: ['surat' => $application->reference_no]);

        return Storage::disk('local')->response($application->letter_path, "{$application->reference_no}.pdf", ['Content-Type' => 'application/pdf']);
    }

    /**
     * The scanned letter of a quota that was approved before this system existed.
     */
    public function legacyLetter(TpcQuota $quota): StreamedResponse
    {
        abort_unless(QuotaAccess::canViewQuota(auth()->user(), $quota), 403);
        abort_unless(filled($quota->letter_path) && Storage::disk('local')->exists($quota->letter_path), 404);

        AuditLogger::log('download', $quota, meta: ['surat' => $quota->letter_no]);

        return Storage::disk('local')->response($quota->letter_path);
    }

    private function unsentLetter(TpcQuotaApplication $application): Response
    {
        $isDraft = $application->status === TpcQuotaApplication::STATUS_APPROVAL;

        abort_unless($isDraft || $application->status === TpcQuotaApplication::STATUS_DECIDED, 404);

        return response(QuotaLetter::render($application, QuotaPeriods::preview($application), $isDraft), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$application->reference_no}.pdf\"",
        ]);
    }
}
