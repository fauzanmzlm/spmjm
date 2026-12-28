<?php

namespace Tests\Feature;

use App\Models\Nurse;
use App\Models\NurseLicense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ApcVerificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $licence
     */
    #[DataProvider('states')]
    public function test_anyone_can_check_whether_an_apc_is_valid_today(string $today, array $licence, string $label): void
    {
        $this->travelTo($today);
        $license = $this->apc($licence);

        $this->get($license->verificationUrl())
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee($label)
            ->assertSee('Nur Aisyah binti Ali')
            ->assertSee('125990/2028')
            ->assertSee('Hospital Damai')
            ->assertSee('01/01/2028 – 31/12/2028')
            ->assertDontSee('900101145555')
            ->assertDontSee('Digantikan oleh');
    }

    /**
     * @return array<string, array{0: string, 1: array<string, mixed>, 2: string}>
     */
    public static function states(): array
    {
        return [
            'valid' => ['2028-12-31 23:00', [], 'SAH / VALID'],
            'not started' => ['2027-12-31 23:00', [], 'BELUM BERMULA / NOT YET VALID'],
            'ended' => ['2029-01-01 00:00', [], 'TAMAT / EXPIRED'],
            'expired by hand' => ['2028-05-01', ['status' => 'luput'], 'TAMAT / EXPIRED'],
            'suspended' => ['2028-05-01', ['status' => 'digantung'], 'DIGANTUNG / SUSPENDED'],
            'cancelled' => ['2028-05-01', ['status' => 'dibatalkan', 'cancelled_reason' => 'Digantikan oleh RON-2028-0001'], 'DIBATALKAN / CANCELLED'],
        ];
    }

    public function test_only_an_apc_token_opens_a_certificate(): void
    {
        NurseLicense::factory()->ron(2028)->create(['verification_token' => 'token-ron']);

        foreach (['token-ron', 'tiada'] as $token) {
            $this->get(route('apc.verify', $token))->assertNotFound()->assertSee('Sijil tidak ditemui');
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function apc(array $attributes): NurseLicense
    {
        return NurseLicense::factory()
            ->for(Nurse::factory()->state(['name' => 'Nur Aisyah binti Ali', 'ic_no' => '900101145555']))
            ->apc(2028)
            ->create(['license_no' => '125990/2028', 'practice_place' => 'Hospital Damai', 'verification_token' => 'token-apc', ...$attributes]);
    }
}
