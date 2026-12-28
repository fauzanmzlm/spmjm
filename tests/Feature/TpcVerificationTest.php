<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\TpcCertificate;
use App\Models\TpcNurse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TpcVerificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: array<string, mixed>, 2: string}>
     */
    public static function states(): array
    {
        return [
            'hari pertama' => ['2026-12-15 00:00:00', [], 'SAH / VALID'],
            'hari akhir' => ['2027-12-14 23:59:00', [], 'SAH / VALID'],
            'belum bermula' => ['2026-12-14 23:59:00', [], 'BELUM BERMULA / NOT YET VALID'],
            'tamat' => ['2027-12-15 00:00:00', [], 'TAMAT / EXPIRED'],
            'dibatalkan' => ['2027-01-10 09:00:00', ['cancelled_on' => '2027-01-02', 'cancelled_reason' => 'Sebab sulit'], 'DIBATALKAN / CANCELLED'],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    #[DataProvider('states')]
    public function test_verification_page_states(string $now, array $attributes, string $status): void
    {
        $certificate = $this->certificate($attributes);
        $this->travelTo($now);

        $response = $this->get($certificate->verificationUrl())
            ->assertOk()
            ->assertSeeText([$status, 'T2468', 'Maria Santos', 'Hospital Seri Damai', '15/12/2026', '14/12/2027'])
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $isValid = $status === 'SAH / VALID';
        $response->assertSeeText($isValid ? 'Sijil ini hanya sah di tempat amalan di atas.' : 'Sijil ini tidak sah digunakan hari ini.')
            ->assertDontSeeText($isValid ? 'tidak sah digunakan' : 'hanya sah di tempat amalan');

        foreach (['SAH / VALID', 'BELUM BERMULA', 'TAMAT /', 'DIBATALKAN'] as $other) {
            if (! str_starts_with($status, $other)) {
                $response->assertDontSeeText($other);
            }
        }
    }

    public function test_verification_page_never_shows_passport_photo_or_reason(): void
    {
        $certificate = $this->certificate(['cancelled_on' => '2027-01-02', 'cancelled_reason' => 'Sebab sulit', 'card_path' => 'tpc/sijil/1/kad.pdf']);

        $this->get($certificate->verificationUrl())
            ->assertOk()
            ->assertDontSee(['P1234567A', 'Sebab sulit', 'kad.pdf', '1992', 'Filipina']);
    }

    /**
     * The code is printed for good, while the registrar may have opened the system through an internal address.
     */
    public function test_printed_address_is_the_public_one(): void
    {
        config(['app.url' => 'https://spmjm.contoh.gov.my/']);
        URL::setRequest(Request::create('http://10.1.2.3:8080/admin/permohonan-tpc/1'));

        $certificate = $this->certificate([]);

        $this->assertSame("https://spmjm.contoh.gov.my/sahkan-tpc/{$certificate->verification_token}", $certificate->verificationUrl());
    }

    public function test_advice_is_given_in_both_languages(): void
    {
        $certificate = $this->certificate();
        $this->get($certificate->verificationUrl())->assertSee('This certificate is valid only at the place of practice above.');

        $certificate->update(['cancelled_on' => today()]);
        $this->get($certificate->verificationUrl())->assertSee('This certificate is not valid for use today.');
    }

    public function test_unknown_or_tpc_number_as_token_is_not_found(): void
    {
        $certificate = $this->certificate();

        foreach (['T2468', (string) $certificate->id, str_repeat('a', 32)] as $token) {
            $this->get("/sahkan-tpc/{$token}")
                ->assertNotFound()
                ->assertSeeText('Sijil tidak ditemui')
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function certificate(array $attributes = []): TpcCertificate
    {
        return TpcCertificate::factory()
            ->for(Facility::factory()->privateHospital()->create(['name' => 'Hospital Seri Damai']))
            ->for(TpcNurse::factory()->create(['tpc_no' => 'T2468', 'name' => 'Maria Santos', 'passport_no' => 'P1234567A']), 'nurse')
            ->startingOn('2026-12-15')
            ->create($attributes);
    }
}
