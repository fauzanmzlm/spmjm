<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Support\AuditLogger;
use App\Support\PaymentLedger;
use App\Support\Tpc\CertificateAccess;
use App\Support\Tpc\CertificateCard;
use App\Support\Tpc\CertificateFormCatalog;
use App\Support\Tpc\CertificateLetter;
use App\Support\Tpc\CertificateWorkflow;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Attachments, cards and letters live on the private disk, so every download is checked and audited here.
 */
class TpcCertificateFileController extends Controller
{
    public function attachment(TpcCertificateApplication $application, string $kind, int $index): StreamedResponse
    {
        $user = auth()->user();
        $isFromHomeBoard = array_key_exists($kind, CertificateFormCatalog::REVIEW_ATTACHMENTS);

        abort_unless(CertificateAccess::canOpenFiles($user, $application) && ! ($isFromHomeBoard && $user->isRole('fasiliti')), 403);

        [$paths, $names] = $isFromHomeBoard
            ? [$application->review_attachments, $application->review_attachment_names]
            : [$application->attachments, $application->attachment_names];
        $path = $paths[$kind][$index] ?? null;

        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        AuditLogger::log('download', $application, meta: ['lampiran' => $kind]);

        return Storage::disk('local')->download($path, str_replace(['/', '\\'], '-', $names[$kind][$path] ?? basename($path)));
    }

    /**
     * The bill, or the receipt once it is paid. Neither shows the passport number, so auditors may open it.
     */
    public function payment(TpcCertificateApplication $application, Payment $payment): Response
    {
        abort_unless(CertificateAccess::canView(auth()->user(), $application), 403);
        abort_unless($application->payments()->whereKey($payment->id)->exists(), 404);

        AuditLogger::log('download', $application, meta: ['bayaran' => $payment->receipt_no ?? $payment->bill_no]);

        return $this->pdf(PaymentLedger::document($payment), $payment->receipt_no ?? $payment->bill_no);
    }

    /**
     * A facility opens the card to print it, which completes the last step the first time.
     */
    public function card(TpcCertificateApplication $application): Response|StreamedResponse
    {
        $response = $this->issued($application, 'card_path', 'kad', fn (): string => CertificateCard::render($application, null));

        if (CertificateWorkflow::canMarkPrinted(auth()->user(), $application)) {
            CertificateWorkflow::markPrinted(auth()->user(), $application);
        }

        return $response;
    }

    public function letter(TpcCertificateApplication $application): Response|StreamedResponse
    {
        return $this->issued($application, 'letter_path', 'surat', fn (): string => CertificateLetter::render($application, null));
    }

    /**
     * An issued document is served as it was frozen. Before that only the ministry sees it, as a draft. A facility
     * cannot print a cancelled certificate again.
     *
     * @param  callable(): string  $draft
     */
    private function issued(TpcCertificateApplication $application, string $column, string $label, callable $draft): Response|StreamedResponse
    {
        $user = auth()->user();
        $certificate = $application->certificate;

        abort_unless(CertificateAccess::canOpenFiles($user, $application), 403);
        abort_if($user->isRole('fasiliti') && ($certificate === null || $certificate->status() === TpcCertificate::CANCELLED), 403);

        if ($certificate === null) {
            abort_unless(in_array($application->status, [TpcCertificateApplication::STATUS_GENERATION, TpcCertificateApplication::STATUS_APPROVAL], true), 404);

            return $this->pdf($draft(), "{$application->reference_no}-draf");
        }

        $path = $certificate->{$column};

        abort_unless(filled($path) && Storage::disk('local')->exists($path), 404);

        AuditLogger::log('download', $application, meta: [$label => $certificate->tpc_no]);

        return Storage::disk('local')->response($path, "{$certificate->tpc_no}-{$label}.pdf", ['Content-Type' => 'application/pdf']);
    }

    private function pdf(string $contents, string $name): Response
    {
        return response($contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$name}.pdf\"",
        ]);
    }
}
