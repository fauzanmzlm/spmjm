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

        $this->actingAs($user)
            ->get(route('modul.tunjuk', 'statistik'))
            ->assertOk()
            ->assertSee('Profiling')
            ->assertSee('Tamat perkhidmatan')
            ->assertSee('Jantina, bangsa dan umur')
            ->assertSee('Senarai kelayakan')
            ->assertSee('Bilangan kursus pengkhususan')
            ->assertSee('Bilangan ijazah, sarjana dan PhD')
            ->assertSee('Kedudukan Anggota Kejururawatan Mengikut Jantina, Bangsa Dan Umur')
            ->assertSee('Norkhomisah binti Che Sa')
            ->assertSee('AHK1-keluar-oktober-2026.xlsx')
            ->assertSee('AHK5-jantina-bangsa-umur.xlsx')
            ->assertSee('Disember 2024')
            ->assertDontSee('710423025792')
            ->assertDontSee('01110930394')
            ->assertDontSee('Kuala Kangkung')
            ->assertDontSee('Sumber Manusia');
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
