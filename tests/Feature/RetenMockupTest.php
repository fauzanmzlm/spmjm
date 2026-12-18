<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RetenMockupTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_bayangan_memaparkan_statistik_tanpa_butiran_peribadi(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('modul.tunjuk', 'pengumpulan-statistik'));

        $response->assertOk()
            ->assertSee('Bayangan')
            ->assertSee('Reten Anggota Kejururawatan')
            ->assertSee('89.4%')
            ->assertSee('6,392')
            ->assertSee('7,149')
            ->assertSee('Hospital Pendang')
            ->assertSee('151')
            ->assertSee('September 2026')
            ->assertSee('PKD Kuala Muda')
            ->assertSee('54.5%')
            ->assertSee('Disember 2024')
            ->assertSee('bukan bacaan rasmi', false)
            ->assertSee('AHK2-pengisian-oktober-2026.xlsx')
            ->assertSee('AHK3-hospital-september-2026.xlsx')
            ->assertSee('AHK3-pkd-september-2026.xlsx')
            ->assertSee('AHK4-jururawat-kanan-oktober-2026.xlsx')
            ->assertSee('AHK1-keluar-oktober-2026.xlsx')
            ->assertSee('Gain-Lost-oktober-2026.xlsx')
            ->assertSee('AHK5-6-7-13-status-kompetensi.xlsx')
            ->assertSee('js/xlsx.full.min.js')
            ->assertSee('js/reten-eksport.js')
            ->assertDontSee('710423025792')
            ->assertDontSee('01110930394')
            ->assertDontSee('Kuala Kangkung')
            ->assertDontSee('Belum dibina');
    }

    public function test_modul_lain_kekal_placeholder(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('modul.tunjuk', 'pengambilan-kontrak'))
            ->assertOk()
            ->assertSee('Belum dibina')
            ->assertDontSee('Reten Anggota Kejururawatan');
    }
}
