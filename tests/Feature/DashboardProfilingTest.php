<?php

namespace Tests\Feature;

use App\Filament\Widgets\IncompleteProfiles;
use App\Filament\Widgets\PendingApprovals;
use App\Filament\Widgets\PendingDocuments;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardProfilingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_guest_is_redirected_from_profiling_dashboard(): void
    {
        $this->get('/admin/profiling-dashboard')
            ->assertRedirect('/admin/login');
    }

    #[DataProvider('staffEmails')]
    public function test_staff_sees_profiling_dashboard_widgets(string $email): void
    {
        $user = User::query()->where('email', $email)->first();

        $this->actingAs($user)
            ->get('/admin/profiling-dashboard')
            ->assertOk()
            ->assertSee('Dashboard Profiling')
            ->assertSee('Jumlah Jururawat')
            ->assertSee('Jururawat Aktif')
            ->assertSee('Profil Tidak Lengkap')
            ->assertSee('Lesen Hampir Luput')
            ->assertSee('Menunggu Pengesahan')
            ->assertSee('Tidak Boleh Amal')
            ->assertSee('Status Semasa')
            ->assertSee('Taburan Wad')
            ->assertSee('Kelengkapan Profil')
            ->assertSee('Amaran Luput APC / TPC')
            ->assertSee('Dokumen Menunggu Pengesahan')
            ->assertSee('CPD Hampir Luput')
            ->assertSee('Penilaian Semula Credentialing')
            ->assertSee('Penempatan Terkini')
            ->assertSee('Lihat')
            ->assertDontSee('Kes TPC');
    }

    public function test_admin_sees_seeded_action_and_empty_operation_rows(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin/profiling-dashboard')
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('Farah Idris')
            ->assertSee('Mei Ling Tan')
            ->assertSee('Aina Rahman')
            ->assertSee('Salinan Sijil Amalan Kejururawatan')
            ->assertSee('Tiada CPD hampir luput')
            ->assertSee('Tiada penilaian semula hampir tiba');
    }

    public function test_matron_does_not_see_nurses_from_another_ward(): void
    {
        $matron = User::query()->where('email', 'matron@profiling.demo')->first();

        $this->actingAs($matron)
            ->get('/admin/profiling-dashboard')
            ->assertOk()
            ->assertSee('Aina Rahman')
            ->assertSee('Siti Aminah')
            ->assertDontSee('Farah Idris')
            ->assertDontSee('Mei Ling Tan')
            ->assertDontSee('Nurul Huda');
    }

    public function test_matron_incomplete_and_document_widgets_stay_in_ward_scope(): void
    {
        $matron = User::query()->where('email', 'matron@profiling.demo')->first();

        Livewire::actingAs($matron)
            ->test(IncompleteProfiles::class)
            ->assertSee('Tiada profil tidak lengkap')
            ->assertDontSee('Farah Idris')
            ->assertDontSee('Mei Ling Tan');

        Livewire::actingAs($matron)
            ->test(PendingDocuments::class)
            ->assertSee('Tiada dokumen menunggu')
            ->assertDontSee('Mei Ling Tan');

        Livewire::actingAs($matron)
            ->test(PendingApprovals::class)
            ->assertSee('Aina Rahman')
            ->assertDontSee('Mei Ling Tan');
    }

    public function test_nurse_cannot_open_profiling_dashboard(): void
    {
        $nurse = User::query()->where('email', 'jururawat@profiling.demo')->first();

        $this->actingAs($nurse)
            ->get('/admin/profiling-dashboard')
            ->assertForbidden();
    }

    public function test_system_dashboard_does_not_show_profiling_widgets(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Dashboard SPMJM')
            ->assertDontSee('Status Semasa')
            ->assertDontSee('Amaran Luput APC / TPC')
            ->assertDontSee('Penempatan Terkini');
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
}
