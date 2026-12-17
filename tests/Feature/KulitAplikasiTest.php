<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KulitAplikasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_papan_pemuka_memaparkan_data_contoh(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Ringkasan SPMJM')
            ->assertSee('Permohonan terkini')
            ->assertSee('logo-spmjm.svg')
            ->assertSee('mdi-email-outline')
            ->assertSee('mdi-bell-outline')
            ->assertSee('avatar-profil.svg')
            ->assertSee('mdi-dots-horizontal')
            ->assertSee('SENARAI TUGAS')
            ->assertSee('SEMBANGAN')
            ->assertSee('Semak permohonan APC');
    }

    public function test_menu_brs_membuka_halaman_ringkas(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('modul.tunjuk', 'pengambilan-kontrak'))
            ->assertOk()
            ->assertSee('Pengambilan Jururawat Kontrak')
            ->assertSee('Belum dibina');
    }
}
