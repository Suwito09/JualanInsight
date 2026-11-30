<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ResetPasswordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function penggunaGmail(): User
    {
        return User::factory()->create(['email' => 'toko@gmail.com']);
    }

    public function test_form_lupa_password_bisa_dibuka(): void
    {
        $this->get('/lupa-password')->assertOk()->assertSee('Lupa Kata Sandi');
    }

    public function test_link_login_menuju_lupa_password(): void
    {
        $this->get('/login')->assertOk()->assertSee('Lupa kata sandi?');
    }

    public function test_minta_tautan_untuk_email_terdaftar_mengirim_notifikasi(): void
    {
        Notification::fake();
        $user = $this->penggunaGmail();
        $this->post('/lupa-password', ['email' => 'toko@gmail.com'])
            ->assertRedirect()
            ->assertSessionHas('sukses');
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_minta_tautan_untuk_email_tidak_terdaftar_tidak_mengirim_tapi_jawabannya_sama(): void
    {
        Notification::fake();
        $this->post('/lupa-password', ['email' => 'tidakada@gmail.com'])
            ->assertRedirect()
            ->assertSessionHas('sukses');
        Notification::assertNothingSent();
    }

    public function test_minta_tautan_untuk_bukan_gmail_tidak_mengirim(): void
    {
        Notification::fake();
        $this->post('/lupa-password', ['email' => 'owner@demo.local'])
            ->assertRedirect()
            ->assertSessionHas('sukses');
        Notification::assertNothingSent();
    }

    public function test_form_reset_bisa_dibuka_dengan_token_valid(): void
    {
        $user = $this->penggunaGmail();
        $token = Password::createToken($user);
        $this->get('/reset-password/' . $token . '?email=toko@gmail.com')
            ->assertOk()->assertSee('Atur Ulang Kata Sandi');
    }

    public function test_reset_dengan_token_valid_mengubah_password_dan_login(): void
    {
        $user = $this->penggunaGmail();
        $token = Password::createToken($user);
        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'toko@gmail.com',
            'password' => 'barupassword',
            'password_confirmation' => 'barupassword',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('barupassword', $user->fresh()->password));
    }

    public function test_reset_dengan_token_salah_gagal(): void
    {
        $user = $this->penggunaGmail();
        $hashLama = $user->password;
        $this->post('/reset-password', [
            'token' => 'token-salah',
            'email' => 'toko@gmail.com',
            'password' => 'barupassword',
            'password_confirmation' => 'barupassword',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame($hashLama, $user->fresh()->password);
    }

    public function test_reset_dengan_konfirmasi_tidak_cocok_gagal(): void
    {
        $user = $this->penggunaGmail();
        $token = Password::createToken($user);
        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'toko@gmail.com',
            'password' => 'barupassword',
            'password_confirmation' => 'beda',
        ])->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_reset_bisa_dipakai_dari_domain_admin(): void
    {
        config()->set('app.admin_domain', 'admin.startup.test');
        $user = $this->penggunaGmail();
        $this->get('http://admin.startup.test/lupa-password')->assertOk();
        Notification::fake();
        $this->post('http://admin.startup.test/lupa-password', ['email' => 'toko@gmail.com'])
            ->assertRedirect()
            ->assertSessionHas('sukses');
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_email_reset_memakai_desain_pasar_dan_subcopy_indonesia(): void
    {
        $user = $this->penggunaGmail();
        $token = Password::createToken($user);
        $html = (new ResetPassword($token))->toMail($user)->render();

        $this->assertStringContainsString('img/logo-jualaninsight.png', $html);
        $this->assertStringContainsString('Atur Ulang Kata Sandi', $html);
        $this->assertStringContainsString('Kalau tombol', $html);
        $this->assertStringContainsString('Dashboard penjualan untuk warung dan toko kelontong', $html);
        $this->assertStringNotContainsString("If you're having trouble", $html);
        // Tombol dan tautan cadangan harus mengarah ke URL reset lengkap, bukan token mentah.
        $this->assertStringContainsString('/reset-password/'.$token, $html);
        $this->assertStringNotContainsString('href="'.$token.'"', $html);
    }
}
