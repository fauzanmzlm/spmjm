<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentTypeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_sees_registration_document_types(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin/document-types')
            ->assertOk()
            ->assertSee('Jenis Dokumen')
            ->assertSee('Salinan Sijil Perkahwinan')
            ->assertSee('Salinan Pasport')
            ->assertSee('Salinan Sijil Lahir')
            ->assertSee('Salinan Sijil Akademik')
            ->assertSee('Foto')
            ->assertSee('Salinan Sijil Ikhtisas')
            ->assertSee('Salinan Sijil Pendaftaran dengan Lembaga Jururawat')
            ->assertSee('Salinan Sijil Amalan Kejururawatan')
            ->assertSee('Letter of Good Standing')
            ->assertSee('Salinan VOR')
            ->assertSee('Salinan VOT')
            ->assertSee('Transkrip Latihan')
            ->assertSee('Surat Perisytiharan dari Majikan Terkini')
            ->assertSee('Bayaran Pendaftaran')
            ->assertSee('Resume')
            ->assertSee('Sijil Pengajar (Kolej)/Teaching Methodology')
            ->assertDontSee('Kad Pengenalan')
            ->assertDontSee('Salinan APC')
            ->assertDontSee('Salinan TPC')
            ->assertDontSee('Sijil BLS');
    }

    public function test_admin_dashboard_lists_document_settings_under_maintenance(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Penyelenggaraan')
            ->assertSee('Jenis Dokumen')
            ->assertSee('Senarai Semak Dokumen');
    }

    public function test_nurse_cannot_open_document_types(): void
    {
        $nurse = User::query()->where('email', 'jururawat@profiling.demo')->first();

        $this->actingAs($nurse)
            ->get('/admin/document-types')
            ->assertForbidden();
    }
}
