<?php

namespace Database\Seeders;

use App\Models\Payment;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcQuota;
use App\Models\User;
use App\Support\Tpc\CertificateCard;
use App\Support\Tpc\CertificateFormCatalog;
use App\Support\Tpc\CertificateLetter;
use App\Support\Tpc\CertificateWorkflow;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Fictional foreign nurses of the demo hospital at different stages of the TPC workflow. Needs the quota of
 * TpcQuotaSeeder. Safe to run again.
 */
class TpcCertificateSeeder extends Seeder
{
    public function run(): void
    {
        ['fasiliti' => $applicant, 'unit_tpc' => $unitTpc, 'pendaftar' => $registrar] = TpcQuotaSeeder::accounts();

        if (TpcQuota::currentFor($applicant->facility_id) === null || $applicant->facility->certificateApplications()->exists()) {
            return;
        }

        $ending = $this->certified($applicant, $unitTpc, $registrar, ['nama' => 'Carlo Mendoza', 'pasport' => 'P1000011A', 'warganegara' => 'Filipina', 'jantina' => 'Lelaki', 'tarikh_lahir' => '1990-05-14']);
        $this->moveBack($ending, daysLeft: 6 * 7);

        $valid = $this->certified($applicant, $unitTpc, $registrar, ['nama' => 'Divya Menon', 'pasport' => 'Z2000011', 'warganegara' => 'India', 'tarikh_lahir' => '1988-11-02']);
        CertificateWorkflow::markPrinted($applicant, $valid->application);

        $this->awaitingApproval($applicant, $unitTpc, ['nama' => 'Putu Ayu Wulandari', 'pasport' => 'B3000011', 'warganegara' => 'Indonesia', 'tarikh_lahir' => '1993-07-21']);

        // Short of the employment criteria, and with one confirmation from the home board still to come.
        $inReview = $this->submitted($applicant, ['nama' => 'Thandar Win', 'pasport' => 'MB400011', 'warganegara' => 'Myanmar', 'tarikh_lahir' => '1998-02-09', 'pengalaman_tahun' => 2]);
        CertificateWorkflow::confirmPayment($applicant, $inReview, 'TPC-PROSES', Payment::CHANNEL_SIMULATION);
        $this->review($unitTpc, $inReview, ['vor', 'vot'], isExamined: false);

        $this->submitted($applicant, ['nama' => 'Rina Shrestha', 'pasport' => 'N5000011', 'warganegara' => 'Nepal', 'tarikh_lahir' => '1991-09-30']);

        $elective = $this->submitted($applicant, [
            'nama' => 'Siriporn Chaiyasit', 'pasport' => 'AC600011', 'warganegara' => 'Thailand', 'tarikh_lahir' => '2001-04-18', 'pengalaman_tahun' => 1,
            'tempat_penempatan' => 'Hospital Seri Damai',
            'penempatan_mula' => now()->addMonth()->startOfMonth()->toDateString(),
            'penempatan_tamat' => now()->addMonths(3)->endOfMonth()->toDateString(),
        ], type: 'ET');
        CertificateWorkflow::confirmPayment($applicant, $elective, 'TPC-PROSES', Payment::CHANNEL_SIMULATION);
    }

    /**
     * @param  array<string, mixed>  $nurse
     */
    private function certified(User $applicant, User $unitTpc, User $registrar, array $nurse): TpcCertificate
    {
        $application = $this->awaitingApproval($applicant, $unitTpc, $nurse);
        CertificateWorkflow::approve($registrar, $application);

        return $application->certificate()->sole();
    }

    /**
     * @param  array<string, mixed>  $nurse
     */
    private function awaitingApproval(User $applicant, User $unitTpc, array $nurse): TpcCertificateApplication
    {
        $application = $this->submitted($applicant, $nurse);
        CertificateWorkflow::confirmPayment($applicant, $application, 'TPC-PROSES', Payment::CHANNEL_SIMULATION);
        $this->review($unitTpc, $application, array_keys(CertificateFormCatalog::REVIEW_ATTACHMENTS), isExamined: true);
        CertificateWorkflow::complete($unitTpc, $application);
        CertificateWorkflow::confirmPayment($applicant, $application, 'TPC-SIJIL', Payment::CHANNEL_SIMULATION);
        CertificateWorkflow::generate($unitTpc, $application);

        return $application;
    }

    /**
     * @param  array<string, mixed>  $nurse
     */
    private function submitted(User $applicant, array $nurse, string $type = 'NT'): TpcCertificateApplication
    {
        $application = CertificateWorkflow::start($applicant, $type);
        $directory = $application->storageDirectory();
        $attachments = [];
        $names = [];

        foreach (CertificateFormCatalog::requiredAttachments($application) as $kind) {
            [$path, $name] = $kind === 'gambar'
                ? $this->photo($directory)
                : $this->document($directory, $kind, CertificateFormCatalog::ATTACHMENTS[$kind]);
            $attachments[$kind] = [$path];
            $names[$kind] = [$path => $name];
        }

        CertificateWorkflow::saveDraft($applicant, $application, [
            'form_data' => [...$this->form(), ...$nurse],
            'attachments' => $attachments,
            'attachment_names' => $names,
            'declaration_name' => $applicant->name,
            'declaration_position' => 'Ketua Sumber Manusia',
            'declaration_accepted' => true,
        ]);
        CertificateWorkflow::submit($applicant, $application);

        return $application;
    }

    /**
     * @param  list<string>  $received  confirmations that have arrived from the home board
     */
    private function review(User $unitTpc, TpcCertificateApplication $application, array $received, bool $isExamined): void
    {
        $data = $isExamined ? ['exam_outcome' => 'lulus', 'exam_passed_on' => now()->subMonths(2)->toDateString()] : [];
        $attachments = [];
        $names = [];

        foreach ($received as $kind) {
            [$path, $name] = $this->document($application->reviewDirectory(), $kind, CertificateFormCatalog::REVIEW_ATTACHMENTS[$kind]);
            $data["{$kind}_received_on"] = now()->subWeek()->toDateString();
            $attachments[$kind] = [$path];
            $names[$kind] = [$path => $name];
        }

        CertificateWorkflow::saveReview($unitTpc, $application, [
            'review_data' => $data,
            'review_attachments' => $attachments,
            'review_attachment_names' => $names,
        ]);
    }

    /**
     * Turn a certificate approved today into one that has this many days left, with a history and a card to match.
     */
    private function moveBack(TpcCertificate $certificate, int $daysLeft): void
    {
        $days = (int) today()->addDays($daysLeft)->diffInDays($certificate->expires_on);
        $application = $certificate->application;
        $earlier = fn ($date) => $date->copy()->subDays($days);

        $certificate->update([
            'starts_on' => $earlier($certificate->starts_on),
            'expires_on' => today()->addDays($daysLeft),
            'issued_on' => $earlier($certificate->issued_on),
        ]);
        $certificate->nurse->update(['first_certified_on' => $certificate->starts_on]);
        $application->update(['submitted_at' => $earlier($application->submitted_at)]);
        $application->events()->update(['created_at' => $earlier(now())]);
        $application->payments()->update(['paid_at' => $earlier(now())]);
        CertificateCard::store($application, $certificate);
        CertificateLetter::store($application, $certificate);
    }

    /**
     * @return array{0: string, 1: string} path and original name
     */
    private function document(string $directory, string $kind, string $label): array
    {
        $path = "{$directory}/{$kind}.pdf";
        Storage::disk('local')->put($path, once(fn (): string => Pdf::loadHTML('<h2>Contoh lampiran demo</h2><p>'.e($label).'</p>')->output()));

        return [$path, "{$label}.pdf"];
    }

    /**
     * A drawn silhouette, so nobody's face is used.
     *
     * @return array{0: string, 1: string} path and original name
     */
    private function photo(string $directory): array
    {
        $photo = imagecreatetruecolor(413, 531);
        imagefill($photo, 0, 0, imagecolorallocate($photo, 191, 214, 235));
        $figure = imagecolorallocate($photo, 92, 112, 133);
        imagefilledellipse($photo, 206, 210, 170, 215, $figure);
        imagefilledellipse($photo, 206, 530, 370, 350, $figure);

        ob_start();
        imagepng($photo);
        $path = "{$directory}/gambar.png";
        Storage::disk('local')->put($path, (string) ob_get_clean());

        return [$path, 'gambar.png'];
    }

    /**
     * @return array<string, mixed>
     */
    private function form(): array
    {
        return [
            'jantina' => 'Perempuan',
            'tempat_lahir' => 'Bandar Contoh',
            'taraf_perkahwinan' => 'Bujang',
            'nama_sebelum_kahwin' => null,
            'alamat_tetap' => '12 Jalan Contoh, Bandar Contoh',
            'alamat_surat' => "Asrama Jururawat, No. 1, Jalan Damai\n50450 Kuala Lumpur",
            'telefon' => '012-3000000',
            'emel' => 'jururawat@contoh.test',
            'kelayakan' => 'am',
            'institusi_latihan' => 'Kolej Kejururawatan Contoh',
            'alamat_institusi' => 'Bandar Contoh',
            'latihan_mula' => '2011-06-01',
            'latihan_tamat' => '2014-05-31',
            'pos_basik' => 'Perawatan Rapi',
            'pengalaman_tahun' => 8,
            'lembaga_asal' => 'Lembaga Jururawat Contoh',
            'no_daftar_asal' => 'RN-0000011',
            'tarikh_daftar_asal' => '2014-09-01',
        ];
    }
}
