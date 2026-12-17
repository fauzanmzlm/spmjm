<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tetamu_dihalakan_ke_log_masuk(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_pengguna_boleh_log_masuk(): void
    {
        $user = User::factory()->create([
            'email' => 'pegawai@spmjm.test',
        ]);

        $response = $this->post('/masuk', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('activity_log', [
            'description' => 'log masuk',
            'causer_id' => $user->id,
        ]);
    }

    public function test_log_masuk_gagal_apabila_kata_laluan_salah(): void
    {
        $user = User::factory()->create([
            'email' => 'pegawai@spmjm.test',
        ]);

        $response = $this->from('/masuk')->post('/masuk', [
            'email' => $user->email,
            'password' => 'salah',
        ]);

        $response->assertRedirect('/masuk');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseMissing('activity_log', [
            'description' => 'log masuk',
        ]);
    }
}
