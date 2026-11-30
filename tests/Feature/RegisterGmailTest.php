<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Aturan bos (30 Nov 2026): pendaftaran hanya menerima alamat Gmail.
 */
class RegisterGmailTest extends TestCase
{
    use RefreshDatabase;

    private function daftar(string $email): \Illuminate\Testing\TestResponse
    {
        return $this->post('/register', [
            'name' => 'Warung Gmail',
            'email' => $email,
            'password' => 'demo1234',
            'password_confirmation' => 'demo1234',
            'setuju_syarat' => '1',
        ]);
    }

    public function test_register_email_yahoo_ditolak(): void
    {
        $this->daftar('toko@yahoo.com')
            ->assertSessionHasErrors('email');
        $this->assertSame(0, User::count());
    }

    public function test_register_email_bukan_gmail_ditolak(): void
    {
        $this->daftar('toko@outlook.com')
            ->assertSessionHasErrors('email');
        $this->assertSame(0, User::count());
    }

    public function test_register_domain_mirip_gmail_ditolak(): void
    {
        // Akhiran harus tepat @gmail.com, bukan sekadar mengandungnya.
        $this->daftar('toko@gmail.com.evil.com')
            ->assertSessionHasErrors('email');
        $this->daftar('toko@notgmail.com')
            ->assertSessionHasErrors('email');
        $this->assertSame(0, User::count());
    }

    public function test_register_gmail_diterima(): void
    {
        $this->daftar('toko@gmail.com')
            ->assertRedirect(route('verification.notice'));
        $this->assertSame(1, User::where('email', 'toko@gmail.com')->count());
    }

    public function test_register_gmail_huruf_besar_disimpan_huruf_kecil(): void
    {
        $this->daftar('Toko@Gmail.com')
            ->assertRedirect(route('verification.notice'));
        $this->assertSame(1, User::where('email', 'toko@gmail.com')->count());
    }
}
