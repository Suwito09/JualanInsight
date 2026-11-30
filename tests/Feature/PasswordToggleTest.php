<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ikon mata untuk menampilkan/menyembunyikan password
 * di form login dan daftar.
 */
class PasswordToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_punya_tombol_lihat_password(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('data-lihat-password', false)
            ->assertSee('aria-controls="password"', false)
            ->assertSee('Tampilkan password', false);
    }

    public function test_halaman_daftar_punya_dua_tombol_lihat_password(): void
    {
        $this->get('/register')->assertOk()
            ->assertSee('aria-controls="password"', false)
            ->assertSee('aria-controls="password_confirmation"', false);
    }
}
