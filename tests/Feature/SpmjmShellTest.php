<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SpmjmShellTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_page_shows_spmjm_brand(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Log Masuk')
            ->assertSee('Sistem Pengurusan Maklumat Jururawat Malaysia (SPMJM)')
            ->assertSee('images/jata-negara.svg')
            ->assertSee('Jata Negara')
            ->assertDontSee('images/logo-spmjm.svg', false)
            ->assertDontSee('Logo SPMJM')
            ->assertDontSee('Log masuk ke akaun anda')
            ->assertDontSee('Profiling Jururawat');
    }

    public function test_guest_is_redirected_from_admin_home(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    #[DataProvider('staffEmails')]
    public function test_staff_home_shows_system_dashboard_and_module_menu(string $email): void
    {
        $user = User::query()->where('email', $email)->first();

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Dashboard SPMJM')
            ->assertSee('SPMJM')
            ->assertSee('fi-topbar-brand', false)
            ->assertSee('Kementerian Kesihatan Malaysia')
            ->assertSee('images/jata-negara.svg')
            ->assertSee('Jata Negara')
            ->assertSee('Penyelenggaraan')
            ->assertSee('TPC')
            ->assertSee('Pendaftaran dan APC')
            ->assertSee('Credentialing dan Privileging')
            ->assertDontSee('Pendaftaran Dan APC')
            ->assertSee('Profiling')
            ->assertSee('Jururawat')
            ->assertDontSee('Senarai Jururawat')
            ->assertDontSee('Maklumat Jururawat')
            ->assertSee('Kurikulum')
            ->assertDontSee('Profiling Jururawat');
    }

    public function test_nurse_home_redirects_to_own_profile(): void
    {
        $nurse = User::query()->where('email', 'jururawat@profiling.demo')->first();

        $this->actingAs($nurse)
            ->get('/admin')
            ->assertRedirect('/admin/profil-saya');
    }

    public function test_nurse_does_not_see_staff_module_menu(): void
    {
        $nurse = User::query()->where('email', 'jururawat@profiling.demo')->first();

        $this->actingAs($nurse)
            ->get('/admin/profil-saya')
            ->assertOk()
            ->assertSee('Profil Saya')
            ->assertSee('fi-topbar-brand', false)
            ->assertDontSee('Penyelenggaraan')
            ->assertSee('Permohonan APC')
            ->assertSee('Permohonan RON')
            ->assertDontSee('Rekod APC, RON')
            ->assertDontSee('Kurikulum')
            ->assertDontSee('Meninggal Dunia')
            ->assertDontSee('Belum dibina');
    }

    #[DataProvider('deathRecordViewerEmails')]
    public function test_hr_auditor_and_admin_see_meninggal_dunia_menu(string $email): void
    {
        $user = User::query()->where('email', $email)->first();

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Meninggal Dunia');
    }

    public function test_matron_does_not_see_meninggal_dunia_menu(): void
    {
        $matron = User::query()->where('email', 'matron@profiling.demo')->first();

        $this->actingAs($matron)
            ->get('/admin')
            ->assertOk()
            ->assertDontSee('Meninggal Dunia');
    }

    #[DataProvider('deathRecordViewerEmails')]
    public function test_hr_auditor_and_admin_see_cuti_sakit_menu(string $email): void
    {
        $user = User::query()->where('email', $email)->first();

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Cuti Sakit');
    }

    public function test_matron_does_not_see_cuti_sakit_menu(): void
    {
        $matron = User::query()->where('email', 'matron@profiling.demo')->first();

        $this->actingAs($matron)
            ->get('/admin')
            ->assertOk()
            ->assertDontSee('Cuti Sakit');
    }

    public function test_staff_can_open_placeholder_page(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin/modul/bayaran')
            ->assertOk()
            ->assertSee('Belum dibina')
            ->assertSee('Bayaran');
    }

    public function test_nurse_cannot_open_placeholder_page(): void
    {
        $nurse = User::query()->where('email', 'jururawat@profiling.demo')->first();

        $this->actingAs($nurse)
            ->get('/admin/modul/bayaran')
            ->assertForbidden();
    }

    public function test_unknown_placeholder_returns_not_found(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin/modul/tidak-wujud')
            ->assertNotFound();
    }

    public function test_placeholder_route_for_existing_screen_redirects(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin/modul/maklumat-jururawat')
            ->assertRedirect('/admin/jururawat');
    }

    #[DataProvider('existingStaffScreens')]
    public function test_staff_can_open_existing_screens(string $path): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get($path)
            ->assertOk();
    }

    public function test_profiling_dashboard_stays_under_profiling_module(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();

        $this->actingAs($hr)
            ->get('/admin/profiling-dashboard')
            ->assertOk()
            ->assertSee('Dashboard Profiling');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function staffEmails(): array
    {
        return [
            'matron' => ['matron@profiling.demo'],
            'hr' => ['hr@profiling.demo'],
            'auditor' => ['auditor@profiling.demo'],
            'admin' => ['admin@profiling.demo'],
        ];
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function deathRecordViewerEmails(): array
    {
        return [
            'hr' => ['hr@profiling.demo'],
            'auditor' => ['auditor@profiling.demo'],
            'admin' => ['admin@profiling.demo'],
        ];
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function existingStaffScreens(): array
    {
        return [
            'nurses' => ['/admin/jururawat'],
            'licenses' => ['/admin/nurse-licenses'],
            'credentials' => ['/admin/nurse-credentials'],
            'placements' => ['/admin/nurse-placements'],
            'completeness' => ['/admin/kelengkapan'],
            'meninggal-dunia' => ['/admin/meninggal-dunia'],
            'cuti-sakit' => ['/admin/cuti-sakit'],
            'reports' => ['/admin/laporan'],
            'users' => ['/admin/users'],
            'facilities' => ['/admin/facilities'],
            'apc-types' => ['/admin/apc-types'],
            'document-types' => ['/admin/document-types'],
            'document-checklists' => ['/admin/document-checklists'],
        ];
    }
}
