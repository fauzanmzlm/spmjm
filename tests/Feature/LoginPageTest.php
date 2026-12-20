<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoginPageTest extends TestCase
{
    public function test_login_page_shows_reset_link_shortcuts_and_copyright(): void
    {
        $this->travelTo('2026-12-20 12:00:00');

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Lupa Kata Laluan?')
            ->assertSee('/admin/password-reset/request', false)
            ->assertSee('Portal KKM')
            ->assertSee('https://www.moh.gov.my', false)
            ->assertSee('Video Pengenalan')
            ->assertSee('/video-pengenalan', false)
            ->assertSee('Manual Pengguna')
            ->assertSee('/manual-pengguna', false)
            ->assertSee('Hakcipta Terpelihara © 2026 Kementerian Kesihatan Malaysia')
            ->assertSee('Log Masuk')
            ->assertSee('M8.25 9V5.25A2.25 2.25 0 0 1 10.5 3h6a2.25 2.25 0 0 1 2.25 2.25v13.5A2.25 2.25 0 0 1 16.5 21h-6a2.25 2.25 0 0 1-2.25-2.25V15M12 9l3 3m0 0-3 3m3-3H2.25', false);
    }

    public function test_guest_can_open_password_reset_request_page(): void
    {
        $this->get('/admin/password-reset/request')
            ->assertOk()
            ->assertSee('Lupa kata laluan?')
            ->assertSee('Hantar emel')
            ->assertSee('M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5', false);
    }

    public function test_guest_can_open_video_pengenalan_placeholder(): void
    {
        $this->get('/video-pengenalan')
            ->assertOk()
            ->assertSee('Video Pengenalan')
            ->assertSee('Belum dibina')
            ->assertSee('Kembali ke Log Masuk');
    }

    public function test_guest_can_open_manual_pengguna_placeholder(): void
    {
        $this->get('/manual-pengguna')
            ->assertOk()
            ->assertSee('Manual Pengguna')
            ->assertSee('Belum dibina')
            ->assertSee('Kembali ke Log Masuk');
    }
}
