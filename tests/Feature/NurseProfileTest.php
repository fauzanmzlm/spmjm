<?php

namespace Tests\Feature;

use App\Models\Nurse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NurseProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_sees_practice_status_and_completeness_on_profile(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $response = $this->actingAs($admin)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee('Aina Rahman')
            ->assertSee('Status Amalan')
            ->assertSee('aria-label="Boleh amal"', false)
            ->assertSee('APC aktif')
            ->assertDontSee('APC aktif ·')
            ->assertSee('Kelengkapan')
            ->assertSee('100%')
            ->assertSee('Hospital Kuala Lumpur')
            ->assertSee('Unit Rawatan Rapi')
            ->assertSee('hospital-profil.jpg', false)
            ->assertSee('900101145678')
            ->assertSee('Garis Masa Penempatan')
            ->assertSee('Kelayakan Ikhtisas')
            ->assertSee('Kelayakan Akademik')
            ->assertSee('Tahap Kelayakan')
            ->assertSee('POS BASIK')
            ->assertDontSee('Maklumat Pos Basik')
            ->assertSee('Maklumat Peribadi')
            ->assertSee('Kelayakan')
            ->assertSee('Pengalaman Bekerja')
            ->assertSee('Latihan Transkrip')
            ->assertSee('Majikan')
            ->assertSee('Cuti Sakit')
            ->assertSee('Maklumat APC & Perkhidmatan')
            ->assertDontSee('APC / TPC')
            ->assertSee('Credentialing')
            ->assertSee('Continuing Professional Development (CPD)')
            ->assertSee('Rekod latihan dan mata CPD yang diambil daripada myCPD.')
            ->assertSee('Semak myCPD')
            ->assertSee('Penempatan')
            ->assertSee('Dokumen')
            ->assertSee('Kemaskini')
            ->assertDontSee('Cipta')
            ->assertDontSee('Amaran');

        $this->assertApcServiceTableShowsAinaRecord($response->getContent());
    }

    public function test_profile_without_photo_shows_generated_avatar(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($admin)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee('alt="Aina Rahman"', false)
            ->assertSee('data:image/png;base64', false);
    }

    public function test_profile_with_photo_shows_uploaded_image(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $nurse->forceFill(['photo_path' => 'jururawat/aina.png'])->save();
        $photoUrl = Storage::disk('public')->url('jururawat/aina.png');

        $this->actingAs($admin)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee($photoUrl, false)
            ->assertDontSee('data:image/png;base64', false);
    }

    public function test_auditor_sees_masked_identity_number_on_profile(): void
    {
        $auditor = User::query()->where('email', 'auditor@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($auditor)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee('Aina Rahman')
            ->assertSee('********5678')
            ->assertDontSee('900101145678')
            ->assertSee('Dilindungi')
            ->assertDontSee('Kemaskini');
    }

    public function test_incomplete_profile_shows_alerts_and_missing_items(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N004')->first();

        $this->actingAs($admin)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee('Farah Idris')
            ->assertSee('Status Amalan')
            ->assertSee('aria-label="Tidak boleh amal"', false)
            ->assertSee('Terdapat bendera tatatertib.')
            ->assertSee('Amaran')
            ->assertSee('APC telah luput.')
            ->assertSee('Profil belum lengkap.')
            ->assertSee('Salinan Sijil Amalan Kejururawatan');
    }

    public function test_nurse_sees_own_profile_summary(): void
    {
        $nurseUser = User::query()->where('email', 'jururawat@profiling.demo')->first();

        $response = $this->actingAs($nurseUser)
            ->get('/admin/profil-saya')
            ->assertOk()
            ->assertSee('Aina Rahman')
            ->assertSee('Status Amalan')
            ->assertSee('aria-label="Boleh amal"', false)
            ->assertDontSee('APC aktif ·')
            ->assertSee('Kelengkapan')
            ->assertSee('Hospital Kuala Lumpur')
            ->assertSee('Unit Rawatan Rapi')
            ->assertSee('Kemaskini')
            ->assertDontSee('Hantar Kemaskini')
            ->assertSee('Kelayakan Ikhtisas')
            ->assertSee('Kelayakan Akademik')
            ->assertSee('Tahap Kelayakan')
            ->assertSee('POS BASIK')
            ->assertDontSee('Maklumat Pos Basik')
            ->assertDontSee('Pos Basik')
            ->assertSee('Maklumat Peribadi')
            ->assertSee('Kelayakan')
            ->assertSee('Pengalaman Bekerja')
            ->assertSee('Latihan Transkrip')
            ->assertSee('Majikan')
            ->assertSee('Cuti Sakit')
            ->assertSee('Maklumat APC & Perkhidmatan')
            ->assertDontSee('APC / TPC')
            ->assertSee('Credentialing')
            ->assertSee('Continuing Professional Development (CPD)')
            ->assertSee('Rekod latihan dan mata CPD yang diambil daripada myCPD.')
            ->assertDontSee('Semak myCPD')
            ->assertSee('Penempatan')
            ->assertSee('Dokumen')
            ->assertDontSee('Cipta')
            ->assertSee('data:image/png;base64', false);

        $this->assertApcServiceTableShowsAinaRecord($response->getContent());
    }

    public function test_hr_can_open_edit_form_with_record_summary(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($hr)
            ->get('/admin/jururawat/'.$nurse->id.'/edit')
            ->assertOk()
            ->assertSee('Kemaskini Aina Rahman')
            ->assertSee('N001')
            ->assertSee('Identiti')
            ->assertSee('Gambar Profil')
            ->assertSee('Waris Kecemasan')
            ->assertSee('Pendaftaran')
            ->assertSee('Tatatertib')
            ->assertSee('Kelayakan Ikhtisas')
            ->assertSee('Kelayakan Akademik')
            ->assertSee('Tahap Kelayakan')
            ->assertDontSee('Maklumat Pos Basik')
            ->assertSee('Pengalaman Bekerja')
            ->assertSee('Latihan Transkrip')
            ->assertSee('Majikan')
            ->assertSee('Cuti Sakit')
            ->assertDontSee('APC / TPC');
    }

    public function test_auditor_cannot_open_edit_form(): void
    {
        $auditor = User::query()->where('email', 'auditor@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($auditor)
            ->get('/admin/jururawat/'.$nurse->id.'/edit')
            ->assertForbidden();
    }

    public function test_tpc_nurse_apc_service_table_excludes_tpc_number(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N003')->first();

        $response = $this->actingAs($admin)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee('Mei Ling Tan')
            ->assertSee('Maklumat APC & Perkhidmatan')
            ->assertSee('Tiada rekod APC.')
            ->assertDontSee('APC / TPC');

        $table = $this->apcServiceTableHtml($response->getContent());
        $this->assertStringNotContainsString('TPC-2001', $table);
    }

    private function assertApcServiceTableShowsAinaRecord(string $html): void
    {
        $table = $this->apcServiceTableHtml($html);

        $this->assertStringContainsString('Bil.', $table);
        $this->assertStringContainsString('Tahun', $table);
        $this->assertStringContainsString('No. APC', $table);
        $this->assertStringContainsString('Tarikh APC', $table);
        $this->assertStringContainsString('Tempat Amalan', $table);
        $this->assertStringContainsString('Fax', $table);
        $this->assertStringContainsString('Jenis APC', $table);
        $this->assertStringContainsString('CPD Point', $table);
        $this->assertStringContainsString('Status', $table);
        $this->assertStringContainsString('APC-1001', $table);
        $this->assertStringContainsString('2026', $table);
        $this->assertStringContainsString('Hospital Kuala Lumpur', $table);
        $this->assertStringContainsString('03-26155555', $table);
        $this->assertStringContainsString('Jururawat Berdaftar', $table);
        $this->assertStringContainsString('40', $table);
        $this->assertStringContainsString('Aktif', $table);
        $this->assertStringContainsString('fi-badge', $table);
    }

    private function apcServiceTableHtml(string $html): string
    {
        $matched = preg_match_all('/<table\b[^>]*>.*?<\/table>/s', $html, $matches);

        $this->assertGreaterThan(0, $matched);

        foreach ($matches[0] as $table) {
            if (str_contains($table, 'No. APC')) {
                return $table;
            }
        }

        $this->fail('APC service table was not found.');
    }
}
