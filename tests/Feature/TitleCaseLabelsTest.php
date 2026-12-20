<?php

namespace Tests\Feature;

use App\Models\Nurse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TitleCaseLabelsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_nurse_edit_form_shows_title_case_field_labels(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($hr)
            ->get('/admin/jururawat/'.$nurse->id.'/edit')
            ->assertOk()
            ->assertSee('Tarikh Lahir')
            ->assertSee('No. Staf')
            ->assertSee('No. KP')
            ->assertSee('No. Pasport')
            ->assertSee('Taraf Perkahwinan')
            ->assertSee('Alamat Surat-menyurat');
    }

    public function test_nurses_table_keeps_license_abbreviations_in_column_header(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin/jururawat')
            ->assertOk()
            ->assertSee('Jururawat')
            ->assertDontSee('Maklumat Jururawat')
            ->assertDontSee('Senarai Jururawat')
            ->assertSee('APC / TPC')
            ->assertSee('Jawatan / Gred')
            ->assertSee('Bil.')
            ->assertSee('No. KP');
    }

    public function test_credentials_table_shows_title_case_column_header(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin/nurse-credentials')
            ->assertOk()
            ->assertSee('Penilaian Semula');
    }

    public function test_nurse_profile_shows_title_case_field_labels(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($admin)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee('Telefon Waris')
            ->assertSee('Tarikh Daftar')
            ->assertSee('Sijil Sementara')
            ->assertSee('Peribadi dan Kecemasan')
            ->assertSee('Perkhidmatan dan Pendaftaran')
            ->assertDontSee('Peribadi Dan Kecemasan')
            ->assertSee('Garis Masa Penempatan')
            ->assertSee('Taraf Jawatan')
            ->assertSee('Kelayakan Ikhtisas')
            ->assertSee('Kelayakan Akademik')
            ->assertSee('Tahap Kelayakan')
            ->assertDontSee('Maklumat Pos Basik')
            ->assertSee('Cuti Sakit')
            ->assertDontSee('Tahap kelayakan');
    }

    public function test_nurse_edit_form_shows_title_case_section_headers(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($hr)
            ->get('/admin/jururawat/'.$nurse->id.'/edit')
            ->assertOk()
            ->assertSee('Waris Kecemasan')
            ->assertSee('Kelayakan Ikhtisas')
            ->assertSee('Kelayakan Akademik')
            ->assertSee('Tahap Kelayakan')
            ->assertDontSee('Maklumat Pos Basik');
    }

    public function test_profiling_dashboard_shows_title_case_card_headers(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin/profiling-dashboard')
            ->assertOk()
            ->assertSee('Jumlah Jururawat')
            ->assertSee('Status Semasa')
            ->assertSee('Penempatan Terkini')
            ->assertSee('Amaran Luput APC / TPC');
    }
}
