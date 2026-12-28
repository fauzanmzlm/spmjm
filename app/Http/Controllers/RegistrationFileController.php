<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\RegistrationApplication;
use App\Support\AuditLogger;
use App\Support\PaymentLedger;
use App\Support\Registration\ApplicationKind;
use App\Support\Registration\RegistrationAccess;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Attachments, APCs and RON letters live on the private disk, so every download is checked and audited here.
 */
class RegistrationFileController extends Controller
{
    /**
     * The audit log is open to people who may not know why a RON was asked for, and an attachment's name tells.
     */
    public function attachment(RegistrationApplication $application, string $kind, int $index): StreamedResponse
    {
        abort_unless(RegistrationAccess::canOpenFiles(auth()->user(), $application), 403);

        $path = $application->attachments[$kind][$index] ?? null;

        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        AuditLogger::log('download', $application, meta: ['lampiran' => $application->kind === 'NR' ? 'lampiran' : $kind]);

        return Storage::disk('local')->download($path, $this->fileName($application->attachment_names[$kind][$path] ?? basename($path)));
    }

    /**
     * The bill, or the receipt once it is paid. Neither shows the IC number, so auditors may open it.
     */
    public function payment(RegistrationApplication $application, Payment $payment): Response
    {
        abort_unless(RegistrationAccess::canView(auth()->user(), $application), 403);
        abort_unless($application->payments()->whereKey($payment->id)->exists(), 404);

        AuditLogger::log('download', $application, meta: ['bayaran' => $payment->receipt_no ?? $payment->bill_no]);

        return $this->pdf(PaymentLedger::document($payment), $payment->receipt_no ?? $payment->bill_no);
    }

    /**
     * The issued APC or RON letter as it was frozen. Before that only the registrar sees it, as a draft.
     */
    public function document(RegistrationApplication $application): Response|StreamedResponse
    {
        abort_unless(RegistrationAccess::canOpenDocument(auth()->user(), $application), 403);

        $license = $application->license;

        if ($license === null) {
            return $this->pdf(ApplicationKind::for($application->kind)->render($application, null), "{$application->reference_no}-draf");
        }

        abort_unless(filled($license->document_path) && Storage::disk('local')->exists($license->document_path), 404);

        AuditLogger::log('download', $application, meta: ['dokumen' => $license->license_no]);

        return Storage::disk('local')->response(
            $license->document_path,
            $this->fileName("{$license->license_no}.pdf"),
            ['Content-Type' => 'application/pdf'],
        );
    }

    private function fileName(string $name): string
    {
        return str_replace(['/', '\\'], '-', $name);
    }

    private function pdf(string $contents, string $name): Response
    {
        return response($contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$name}.pdf\"",
        ]);
    }
}
