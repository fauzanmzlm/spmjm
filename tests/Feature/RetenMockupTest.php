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

        $this->actingAs($user)
            ->get(route('modul.tunjuk', 'profiling-dashboard'))
            ->assertOk()
            ->assertSee('Profiling')
            ->assertSee('Dashboard')
            ->assertSee('89.4%')
            ->assertSee('6,392')
            ->assertSee('Hospital Pendang')
            ->assertSee('151')
            ->assertSee('AHK2-pengisian-oktober-2026.xlsx')
            ->assertSee('Gain-Lost-oktober-2026.xlsx')
            ->assertDontSee('Sumber Manusia')
            ->assertDontSee('710423025792');

        $senarai = $this->actingAs($user)
            ->get(route('modul.tunjuk', 'statistik'));

        $senarai->assertOk()
            ->assertSee('Profiling')
            ->assertSee('Jururawat yang bersara, letak jawatan, dibuang kerja dan meninggal dunia')
            ->assertSee('Kedudukan mengikut jantina, bangsa dan umur')
            ->assertSee('Senarai sijil pengkhususan, pos basik dan diploma lanjutan')
            ->assertSee('Bilangan jururawat mengikut kursus pengkhususan')
            ->assertSee('Bilangan jururawat berijazah, sarjana dan PhD')
            ->assertSee('AHK 1')
            ->assertSee('Setiap bulan')
            ->assertDontSee('Norkhomisah binti Che Sa')
            ->assertDontSee('Bayangan')
            ->assertDontSee('bayangan')
            ->assertDontSee('710423025792');

        $this->actingAs($user)
            ->get(route('modul.statistik.tunjuk', 'ahk-1'))
            ->assertOk()
            ->assertSee('Semua statistik')
            ->assertSee('Jururawat yang bersara, letak jawatan, dibuang kerja dan meninggal dunia')
            ->assertSee('Norkhomisah binti Che Sa')
            ->assertSee('AHK1-tamat-perkhidmatan-oktober-2026.xlsx')
            ->assertSee('Oktober 2026')
            ->assertDontSee('Bayangan')
            ->assertDontSee('bayangan')
            ->assertDontSee('710423025792')
            ->assertDontSee('01110930394')
            ->assertDontSee('Kuala Kangkung');

        $this->actingAs($user)
            ->get(route('modul.statistik.tunjuk', 'ahk-5'))
            ->assertOk()
            ->assertSee('Kedudukan mengikut jantina, bangsa dan umur')
            ->assertSee('Disember 2024')
            ->assertSee('Tiada bacaan semasa')
            ->assertDontSee('Norkhomisah binti Che Sa')
            ->assertDontSee('Bayangan');

        $this->actingAs($user)
            ->get(route('modul.statistik.tunjuk', 'tiada'))
            ->assertNotFound();
    }

    public function test_modul_lain_kekal_placeholder(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('modul.tunjuk', 'senarai-cuti-sakit'))
            ->assertOk()
            ->assertSee('Belum dibina')
            ->assertDontSee('Hospital Pendang');
    }
}
