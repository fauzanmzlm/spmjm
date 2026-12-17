<?php

namespace Tests\Feature;

use App\Enums\JenisFasiliti;
use App\Enums\JenisLantikan;
use App\Enums\KeputusanSemakan;
use App\Enums\LapisanSemakan;
use App\Enums\StatusIklan;
use App\Enums\StatusPadanan;
use App\Enums\StatusPermohonan;
use App\Enums\StatusSerahan;
use App\Enums\SumberSejarahStatus;
use App\Models\BarisStatistik;
use App\Models\DokumenPermohonan;
use App\Models\Fasiliti;
use App\Models\GredJawatan;
use App\Models\IklanPengambilan;
use App\Models\Jururawat;
use App\Models\Negeri;
use App\Models\PermohonanKontrak;
use App\Models\RekodKematian;
use App\Models\RekodPerkhidmatan;
use App\Models\SejarahStatusPerkhidmatan;
use App\Models\SemakanPermohonan;
use App\Models\SerahanStatistik;
use App\Models\StatusPerkhidmatan;
use App\Models\SuratPengambilan;
use App\Models\User;
use Database\Seeders\KebenaranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SkemaSumberManusiaTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_memberi_kebenaran_kepada_peranan(): void
    {
        $this->seed();

        $unit = Role::findByName('Unit Pengurusan Sumber');
        $pengarah = Role::findByName('Pengarah');
        $jkn = Role::findByName('JKN/Fasiliti');
        $jururawat = Role::findByName('Jururawat');
        $pentadbir = Role::findByName('Pentadbir Sistem');

        $this->assertTrue($unit->hasPermissionTo('urus-iklan'));
        $this->assertTrue($unit->hasPermissionTo('semak-permohonan'));
        $this->assertTrue($pengarah->hasPermissionTo('sahkan-senarai'));
        $this->assertTrue($jkn->hasPermissionTo('kemaskini-status'));
        $this->assertTrue($jururawat->hasPermissionTo('hantar-permohonan'));
        $this->assertTrue($pentadbir->hasAllPermissions(KebenaranSeeder::KEBENARAN));
        $this->assertDatabaseCount('negeri', 16);
        $this->assertDatabaseHas('gred_jawatan', ['kod' => 'U29']);
        $this->assertDatabaseHas('status_perkhidmatan', ['kod' => 'bertugas']);
    }

    public function test_hubungan_pengambilan_dan_perkhidmatan(): void
    {
        $pengguna = User::factory()->create();
        $negeri = Negeri::query()->create(['kod' => 'TRG', 'nama' => 'Terengganu']);
        $fasiliti = Fasiliti::query()->create([
            'negeri_id' => $negeri->id,
            'kod' => 'HTAA',
            'nama' => 'Hospital Sultanah Nur Zahirah',
            'jenis' => JenisFasiliti::Hospital,
        ]);
        $gred = GredJawatan::query()->create(['kod' => 'U29', 'nama' => 'Jururawat U29']);
        $status = StatusPerkhidmatan::query()->create(['kod' => 'bertugas', 'nama' => 'Bertugas']);

        $jururawat = Jururawat::query()->create([
            'pengguna_id' => $pengguna->id,
            'no_kad_pengenalan' => '900101015555',
            'nama' => 'Siti Aminah',
            'warganegara' => true,
        ]);

        $iklan = IklanPengambilan::query()->create([
            'rujukan' => 'IKLAN-2026-001',
            'tajuk' => 'Jururawat kontrak',
            'fasiliti_id' => $fasiliti->id,
            'gred_jawatan_id' => $gred->id,
            'kuota' => 5,
            'tarikh_buka' => '2026-01-01',
            'tarikh_tutup' => '2026-01-31',
            'status' => StatusIklan::Disiarkan,
            'dicipta_oleh' => $pengguna->id,
        ]);

        $permohonan = PermohonanKontrak::query()->create([
            'iklan_pengambilan_id' => $iklan->id,
            'jururawat_id' => $jururawat->id,
            'fasiliti_dipohon_id' => $fasiliti->id,
            'tarikh_mohon' => now(),
            'status' => StatusPermohonan::Diluluskan,
        ]);

        DokumenPermohonan::query()->create([
            'permohonan_kontrak_id' => $permohonan->id,
            'jenis_dokumen' => 'kad_pengenalan',
            'nama_fail' => 'kp.pdf',
            'laluan' => 'dokumen/kp.pdf',
        ]);

        SemakanPermohonan::query()->create([
            'permohonan_kontrak_id' => $permohonan->id,
            'lapisan' => LapisanSemakan::Unit,
            'keputusan' => KeputusanSemakan::Lulus,
            'disemak_oleh' => $pengguna->id,
            'disemak_pada' => now(),
        ]);

        SuratPengambilan::query()->create([
            'permohonan_kontrak_id' => $permohonan->id,
            'no_rujukan' => 'SPMJM/2026/001',
            'tajuk' => 'Surat tawaran',
            'dijana_pada' => now(),
        ]);

        $rekod = RekodPerkhidmatan::query()->create([
            'jururawat_id' => $jururawat->id,
            'fasiliti_id' => $fasiliti->id,
            'gred_jawatan_id' => $gred->id,
            'permohonan_kontrak_id' => $permohonan->id,
            'jenis_lantikan' => JenisLantikan::Kontrak,
            'tarikh_mula' => '2026-02-01',
            'status_perkhidmatan_id' => $status->id,
            'dikemaskini_oleh' => $pengguna->id,
        ]);

        SejarahStatusPerkhidmatan::query()->create([
            'rekod_perkhidmatan_id' => $rekod->id,
            'status_baharu_id' => $status->id,
            'sebab' => 'Lantikan kontrak',
            'sumber' => SumberSejarahStatus::Pengambilan,
            'direkod_oleh' => $pengguna->id,
        ]);

        RekodKematian::query()->create([
            'jururawat_id' => $jururawat->id,
            'padanan' => StatusPadanan::TidakPadan,
        ]);

        $serahan = SerahanStatistik::query()->create([
            'fasiliti_id' => $fasiliti->id,
            'tahun' => 2026,
            'bulan' => 2,
            'status' => StatusSerahan::Draf,
            'dihantar_oleh' => $pengguna->id,
        ]);

        BarisStatistik::query()->create([
            'serahan_statistik_id' => $serahan->id,
            'gred_jawatan_id' => $gred->id,
            'jenis_lantikan' => JenisLantikan::Kontrak,
            'bilangan' => 5,
        ]);

        $jururawat->load([
            'pengguna',
            'permohonanKontrak.iklanPengambilan',
            'rekodPerkhidmatan.fasiliti',
            'rekodKematian',
        ]);
        $permohonan->load(['suratPengambilan', 'rekodPerkhidmatan']);
        $serahan->load('barisStatistik');
        $fasiliti->load('negeri');

        $this->assertTrue($jururawat->pengguna->is($pengguna));
        $this->assertTrue($jururawat->permohonanKontrak->first()->iklanPengambilan->is($iklan));
        $this->assertTrue($jururawat->rekodPerkhidmatan->first()->fasiliti->is($fasiliti));
        $this->assertTrue($permohonan->suratPengambilan->permohonanKontrak->is($permohonan));
        $this->assertTrue($permohonan->rekodPerkhidmatan->is($rekod));
        $this->assertSame(1, $permohonan->semakanPermohonan()->count());
        $this->assertSame(1, $permohonan->dokumenPermohonan()->count());
        $this->assertTrue($jururawat->rekodKematian->jururawat->is($jururawat));
        $this->assertSame(5, $serahan->barisStatistik->first()->bilangan);
        $this->assertTrue($fasiliti->negeri->is($negeri));
    }
}
