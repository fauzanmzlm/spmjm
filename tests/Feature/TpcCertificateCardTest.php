<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\LicenseType;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Support\Tpc\CertificateCard;
use App\Support\Tpc\CertificateLetter;
use App\Support\Tpc\CertificateSubmission;
use App\Support\Tpc\TpcNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestView;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TpcCertificateCardTest extends TestCase
{
    use RefreshDatabase;

    private Facility $hospital;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2026-12-15 09:00:00');
        $this->hospital = Facility::factory()->privateHospital()->create(['name' => 'Hospital Seri Damai']);
    }

    /**
     * @return array<string, array{0: int, 1: list<string>, 2: string}>
     */
    public static function issuedNumbers(): array
    {
        return [
            'belum ada rekod' => [1, [], 'T0001'],
            'bermula selepas rekod lama MOH' => [5517, [], 'T5517'],
            'satu selepas yang tertinggi' => [1, ['T0003', 'T0009'], 'T0010'],
            'lebih empat digit' => [1, ['T9999'], 'T10000'],
            'T10000 lebih tinggi daripada T9999' => [1, ['T10000', 'T9999'], 'T10001'],
        ];
    }

    /**
     * @param  list<string>  $issued
     */
    #[DataProvider('issuedNumbers')]
    public function test_next_number(int $firstNumber, array $issued, string $expected): void
    {
        config(['spmjm.tpc.first_number' => $firstNumber]);

        foreach ($issued as $number) {
            TpcNurse::factory()->create(['tpc_no' => $number]);
        }

        $this->assertSame($expected, TpcNumber::next());
    }

    public function test_next_number_skips_those_of_older_certificates(): void
    {
        config(['spmjm.tpc.first_number' => 1]);
        TpcNurse::factory()->create(['tpc_no' => 'T0009']);
        TpcCertificateApplication::factory()->renewal()->create(['legacy_tpc_no' => 'T0010']);
        $nurse = new Nurse(['name' => 'Jururawat KKM', 'staff_no' => 'N900', 'ic_no' => '900101015555', 'facility_id' => Facility::factory()->create()->id]);
        $nurse->save();
        NurseLicense::query()->create([
            'nurse_id' => $nurse->id,
            'license_type_id' => LicenseType::query()->firstOrCreate(['code' => 'TPC'], ['name' => 'Temporary Practising Certificate'])->id,
            'license_no' => 'T0011',
        ]);

        $this->assertSame('T0012', TpcNumber::next());
    }

    public function test_card_shows_the_certificate_and_a_link_to_check_it(): void
    {
        $application = $this->readyApplication(['nama' => 'Maria Santos', 'pasport' => 'P1234567A']);
        $certificate = $this->certificateFor($application, 'T2468');

        $this->assertStringEndsWith("/sahkan-tpc/{$certificate->verification_token}", $certificate->verificationUrl());

        $this->card($application, $certificate)
            ->assertSeeTextInOrder([
                'NURSING BOARD MALAYSIA', 'MINISTRY OF HEALTH MALAYSIA',
                'Temporary Practising Certificate No:', 'T2468',
                'Name:', 'MARIA SANTOS',
                'Passport No:', 'P1234567A',
                'Valid Date:', '15.12.2026 to 14.12.2027',
                'Position:', 'Registered Nurse',
                'Registrar', 'Nursing Board Malaysia',
                'This Temporary Practising Certificate is to enable the holder to practice as a "Registered Nurse" at', 'HOSPITAL SERI DAMAI', 'only.',
                'Date of Issue:', '15.12.2026',
                'Scan to check that this certificate is still valid.',
                'Place of Practice:', 'HOSPITAL SERI DAMAI',
            ])
            ->assertDontSeeText('DRAF');

        $this->assertStringStartsWith('data:image/png;base64,', CertificateCard::data($application, $certificate)['qrCode']);
    }

    public function test_draft_card_has_no_number_and_no_qr_code(): void
    {
        $application = $this->readyApplication();

        $this->assertNull(CertificateCard::data($application, null)['qrCode']);
        $this->card($application, null)
            ->assertSeeText('DRAF')
            ->assertSeeText('To be set on approval')
            ->assertDontSeeText('Scan to check')
            ->assertDontSeeText('T0');
    }

    public function test_renewal_draft_keeps_the_existing_number(): void
    {
        $nurse = TpcNurse::factory()->create(['tpc_no' => 'T0007']);
        $known = TpcCertificateApplication::factory()->for($this->hospital)->renewal($nurse)->ready()->create();
        $legacy = TpcCertificateApplication::factory()->for($this->hospital)->renewal()->ready()->create(['legacy_tpc_no' => 'T2468']);

        $this->card($known, null)->assertSeeText('T0007')->assertSeeText('DRAF');
        $this->card($legacy, null)->assertSeeText('T2468');
    }

    public function test_long_names_and_a_landscape_photo_stay_on_one_page(): void
    {
        $this->hospital->update(['name' => str_pad('Hospital Pakar Antarabangsa Perubatan dan Pembedahan Seri Damai Kuala Lumpur', 90, ' Utara')]);
        $application = $this->readyApplication(['nama' => str_pad('Maria Cristina Dela Cruz Santos Villanueva', 80, ' Buenaventura')]);
        Storage::disk('local')->put($application->attachments['gambar'][0], UploadedFile::fake()->image('lebar.jpg', 3000, 2000)->getContent());

        $data = CertificateCard::data($application, $this->certificateFor($application, 'T2468'));
        $photo = getimagesizefromstring(base64_decode(str($data['photo'])->after('base64,')->toString()));
        $this->assertSame([350, 450], [$photo[0], $photo[1]]);

        $pdf = CertificateCard::render($application, $this->certificateFor($application, 'T5517'));
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(1, preg_match_all('#/Type\s*/Page\b#', $pdf));
        $this->assertLessThan(1_000_000, strlen($pdf));
    }

    /**
     * Decoding a picture takes four bytes for each pixel, so a huge one would stop the server while the card is made.
     */
    public function test_photo_with_too_many_pixels_is_refused_before_it_reaches_the_card(): void
    {
        $application = $this->readyApplication();
        $size = pack('NN', 9000, 9000)."\x08\x02\x00\x00\x00";
        $header = "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.$size.pack('N', crc32("IHDR{$size}"));
        Storage::disk('local')->put($application->attachments['gambar'][0], $header);

        try {
            CertificateSubmission::validate($application);
            $this->fail('An oversized photo was accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame(['attachments.gambar' => ['Gambar terlalu besar. Had 16 megapiksel.']], $exception->errors());
        }
    }

    public function test_card_and_letter_are_kept_with_the_application(): void
    {
        $application = $this->readyApplication();
        $certificate = $this->certificateFor($application, 'T2468');

        $paths = [CertificateCard::store($application, $certificate), CertificateLetter::store($application, $certificate)];

        $this->assertSame(["{$application->storageDirectory()}/kad.pdf", "{$application->storageDirectory()}/surat.pdf"], $paths);
        Storage::disk('local')->assertExists($paths);
    }

    public function test_letter_tells_immigration_who_may_practise_where(): void
    {
        $application = $this->readyApplication(['nama' => 'Maria Santos', 'pasport' => 'P1234567A']);
        $certificate = $this->certificateFor($application, 'T2468');

        $this->view('reports.tpc-certificate-letter', CertificateLetter::data($application, $certificate))
            ->assertSeeTextInOrder(['Pegawai Dagang', 'Jabatan Imigresen Malaysia', 'MARIA SANTOS', 'P1234567A', 'T2468', 'Hospital Seri Damai', '15/12/2026 hingga 14/12/2027', 'Pendaftar Ujian'])
            ->assertDontSeeText('DRAF');

        $this->view('reports.tpc-certificate-letter', CertificateLetter::data($application, null))
            ->assertSeeText('DRAF')
            ->assertSeeText('Diberi semasa pengesahan');
    }

    /**
     * @param  array<string, mixed>  $formData
     */
    private function readyApplication(array $formData = []): TpcCertificateApplication
    {
        return TpcCertificateApplication::factory()->for($this->hospital)->ready($formData)->withStatus('menunggu_pengesahan')->create();
    }

    private function certificateFor(TpcCertificateApplication $application, string $number): TpcCertificate
    {
        return TpcCertificate::factory()
            ->for($this->hospital)
            ->for(TpcNurse::factory()->create(['tpc_no' => $number]), 'nurse')
            ->startingOn('2026-12-15')
            ->create();
    }

    private function card(TpcCertificateApplication $application, ?TpcCertificate $certificate): TestView
    {
        return $this->view('reports.tpc-card', CertificateCard::data($application, $certificate));
    }
}
