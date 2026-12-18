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
            ->get(route('modul.tunjuk', 'pendaftaran-pengguna'))
            ->assertOk()
            ->assertSee('Belum dibina')
            ->assertDontSee('Hospital Pendang');
    }

    public function test_maklumat_jururawat_ada_senarai_butiran_dan_apc(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('modul.tunjuk', 'maklumat-jururawat'))
            ->assertOk()
            ->assertSee('Maklumat Jururawat')
            ->assertSee('Siti Mariam Binti Hassan')
            ->assertSee('No. Pendaftaran')
            ->assertSee('Tindakan')
            ->assertDontSee('Belum dibina')
            ->assertDontSee('750108045220')
            ->assertDontSee('norshidah.is@moh.gov.my');

        $this->actingAs($user)
            ->get(route('modul.jururawat.tunjuk', 'jr-1'))
            ->assertOk()
            ->assertSee('Maklumat Latihan')
            ->assertSee('HS-Anatomy, Physiology & Biochemistry')
            ->assertSee('Semak')
            ->assertDontSee('750108045220');

        $this->actingAs($user)
            ->get(route('modul.jururawat.baharu'))
            ->assertOk()
            ->assertSee('Pendaftaran Baharu')
            ->assertSee('No. KP / Tentera / Pasport');

        $this->actingAs($user)
            ->get(route('modul.jururawat.kemaskini', 'jr-1'))
            ->assertOk()
            ->assertSee('Siti Mariam Binti Hassan')
            ->assertSee('Kelayakan Ikhtisas')
            ->assertSee('modal-ikhtisas', false)
            ->assertSee('js-hapus-baris', false)
            ->assertDontSee('ikhtisas_kelayakan', false);

        $this->actingAs($user)
            ->get(route('modul.jururawat.apc', ['jr-1', 'apc-2026']))
            ->assertOk()
            ->assertSee('Kebidanan I')
            ->assertSee('Simpan & Pilih', false)
            ->assertSee('Hospital Sultanah Bahiyah');

        $this->actingAs($user)
            ->get(route('modul.jururawat.tunjuk', 'tiada'))
            ->assertNotFound();

        $this->actingAs($user)
            ->get(route('modul.jururawat.apc', ['jr-1', 'tiada']))
            ->assertNotFound();
    }

    public function test_cuti_sakit_dan_meninggal_diasingkan(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('modul.tunjuk', 'senarai-cuti-sakit'))
            ->assertOk()
            ->assertSee('Senarai Jururawat Cuti Sakit')
            ->assertSee('Nur Aisyah Binti Rahman')
            ->assertSee('Tarikh Mula')
            ->assertSee('Tempoh (Hari)')
            ->assertSee('Tindakan')
            ->assertSee('tinymce.min.js', false)
            ->assertSee("language: 'ms'", false)
            ->assertSee('btn-info', false)
            ->assertSee('btn-warning', false)
            ->assertSee('btn-danger', false)
            ->assertSee('Lihat')
            ->assertSee('Hapus')
            ->assertDontSee('Tarikh Meninggal')
            ->assertDontSee('Bayangan');

        $this->actingAs($user)
            ->get(route('modul.cuti.tunjuk', 'cs-1'))
            ->assertOk()
            ->assertSee('Demam dan jangkitan tekak')
            ->assertSee('Kemas Kini')
            ->assertDontSee('Tarikh Meninggal');

        $this->actingAs($user)
            ->get(route('modul.tunjuk', 'senarai-meninggal-dunia'))
            ->assertOk()
            ->assertSee('Senarai Jururawat Meninggal Dunia')
            ->assertSee('Farah Nabila Binti Yusof')
            ->assertSee('Tarikh Meninggal')
            ->assertDontSee('Tempoh (Hari)')
            ->assertDontSee('Bayangan');

        $this->actingAs($user)
            ->get(route('modul.meninggal.tunjuk', 'md-1'))
            ->assertOk()
            ->assertSee('Meninggal dunia di hospital selepas sakit yang berpanjangan.')
            ->assertDontSee('Tarikh Mula Cuti Sakit');

        $this->actingAs($user)
            ->get(route('modul.cuti.tunjuk', 'tiada'))
            ->assertNotFound();
    }
}
