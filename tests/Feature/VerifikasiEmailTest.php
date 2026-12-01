<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Kirim ulang link verifikasi dibatasi 1 menit sekali (1 Des 2026):
 * satu email per menit per pengguna; kalau diklik lagi sebelum satu
 * menit, kembali ke halaman verifikasi dengan pesan ramah (bukan 429).
 */
class VerifikasiEmailTest extends TestCase
{
    use RefreshDatabase;

    private function buatPenggunaBelumVerifikasi(): User
    {
        return User::factory()->unverified()->create(['role' => 'owner']);
    }

    public function test_kirim_ulang_pertama_mengirim_email_verifikasi(): void
    {
        Notification::fake();
        $user = $this->buatPenggunaBelumVerifikasi();

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertRedirect()
            ->assertSessionHas('sukses');

        Notification::assertSentTo($user, VerifyEmail::class);

        $this->actingAs($user)->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('1 menit sekali');
    }

    public function test_kirim_ulang_kedua_dalam_satu_menit_ditolak_dengan_pesan_ramah(): void
    {
        Notification::fake();
        $user = $this->buatPenggunaBelumVerifikasi();

        $this->actingAs($user)->post(route('verification.send'))->assertRedirect();
        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertRedirect()
            ->assertSessionHasErrors('verifikasi');

        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
    }

    public function test_kirim_ulang_bisa_lagi_setelah_satu_menit(): void
    {
        Notification::fake();
        $user = $this->buatPenggunaBelumVerifikasi();

        $this->actingAs($user)->post(route('verification.send'))->assertRedirect();
        $this->travel(61)->seconds();
        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertRedirect()
            ->assertSessionHas('sukses');

        Notification::assertSentToTimes($user, VerifyEmail::class, 2);
    }
}
