<?php

namespace Tests\Feature;

use App\Models\ApcType;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\RegistrationApplication;
use App\Support\PaymentLedger;
use App\Support\Registration\ApcCertificate;
use App\Support\Registration\RonLetter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_apc_says_who_may_practise_and_until_when(): void
    {
        [$application, $license] = $this->issuedApc();

        $data = ApcCertificate::data($application, $license);

        $this->assertSame(['1/2028', 'NUR AISYAH BINTI ALI', '900101145555', 'LJM-59838'], [$data['number'], $data['name'], $data['icNo'], $data['ljmNo']]);
        $this->assertSame(['Jururawat', '31hb Disember 2028', '01/01/2028', '8hb. September 2027'], [$data['title'], $data['expiresOn'], $data['startsOn'], $data['issuedOn']]);
        $this->assertSame('Puan Pendaftar', $data['registrarName']);
        $this->assertStringStartsWith('data:image/png;base64,', $data['qrCode']);
        $this->assertNull($data['receipt']);

        $html = view('reports.apc-certificate', $data)->render();

        foreach (['JADUAL KEEMPAT', 'PERATURAN-PERATURAN PENDAFTARAN JURURAWAT 1985', '(Peraturan 8)', 'PERAKUAN PENGAMALAN JURURAWAT TAHUNAN', 'LJM-59838', '31hb Disember 2028'] as $text) {
            $this->assertStringContainsString($text, $html);
        }

        $this->assertStringNotContainsString('DRAF', $html);
        $this->assertStringNotContainsString('No. Resit', $html);
    }

    public function test_the_apc_names_the_receipt_when_something_was_paid(): void
    {
        [$application, $license] = $this->issuedApc();
        PaymentLedger::settle(PaymentLedger::open($application, 'APC', 'Denda lewat pembaharuan APC', 1000), $license->nurse->user()->create(['name' => 'A', 'email' => 'a@contoh.test', 'password' => 'x']), 'simulasi');

        $receipt = ApcCertificate::data($application, $license)['receipt'];

        $this->assertSame('RM10.00', $receipt->amountLabel());
        $this->assertStringContainsString($receipt->receipt_no, view('reports.apc-certificate', ApcCertificate::data($application, $license))->render());
    }

    #[DataProvider('titles')]
    public function test_the_apc_names_the_nurse_category(string $type, string $title): void
    {
        [$application] = $this->issuedApc($type);

        $this->assertSame($title, ApcCertificate::data($application, null)['title']);
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    public static function titles(): array
    {
        return [['JB', 'Jururawat'], ['JM', 'Jururawat Masyarakat'], ['PJ', 'Penolong Jururawat'], ['BD', 'Bidan']];
    }

    public function test_a_draft_has_no_number_and_no_code(): void
    {
        [$apc] = $this->issuedApc();
        $ron = RegistrationApplication::factory()->ron()->create();

        foreach (['reports.apc-certificate' => ApcCertificate::data($apc, null), 'reports.ron-letter' => RonLetter::data($ron, null)] as $view => $data) {
            $this->assertNull($data['number']);
            $this->assertStringContainsString('DRAF', view($view, $data)->render());
        }

        $this->assertNull(ApcCertificate::data($apc, null)['qrCode']);
    }

    public function test_the_ron_letter_warns_against_practising(): void
    {
        $nurse = Nurse::factory()->create(['name' => 'Nur Aisyah binti Ali', 'ic_no' => '900101145555', 'ljm_no' => 'LJM-59838']);
        $application = RegistrationApplication::factory()->for($nurse)->ron(3)->create(['reference_no' => 'PA-NR-2027-0001']);
        $license = NurseLicense::factory()->for($nurse)->ron(2027, 3)->create(['license_no' => 'RON-2027-0001', 'registrar_name' => 'Puan Pendaftar']);

        $html = view('reports.ron-letter', RonLetter::data($application, $license))->render();

        foreach (['NUR AISYAH BINTI ALI', '900101145555', 'LJM-59838', 'RON-2027-0001', '01/02/2027 hingga 31/12/2029', 'Puan Pendaftar', 'tidak dibenarkan mengamalkan kejururawatan di Malaysia tanpa APC yang sah'] as $text) {
            $this->assertStringContainsString($text, $html);
        }

        $this->assertStringStartsWith('%PDF', RonLetter::render($application, $license));
    }

    public function test_a_long_name_still_fits_on_one_page(): void
    {
        [$application, $license] = $this->issuedApc();
        $application->update(['nurse_name' => str_repeat('Nur Aisyah ', 8).'Ab']);

        $pdf = ApcCertificate::render($application, $license);

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(1, preg_match_all('#/Type /Page\b#', $pdf));
    }

    /**
     * @return array{0: RegistrationApplication, 1: NurseLicense}
     */
    private function issuedApc(string $type = 'JB'): array
    {
        $nurse = Nurse::factory()->create(['name' => 'Nur Aisyah binti Ali', 'ic_no' => '900101145555', 'ljm_no' => 'LJM-59838']);
        $application = RegistrationApplication::factory()->for($nurse)->create([
            'year' => 2028,
            'apc_type_id' => ApcType::query()->where('code', $type)->sole()->id,
        ]);
        $license = NurseLicense::factory()->for($nurse)->apc(2028)->create([
            'license_no' => '1/2028',
            'issued_at' => '2027-09-08',
            'registrar_name' => 'Puan Pendaftar',
            'verification_token' => 'abc123',
        ]);

        return [$application, $license];
    }
}
