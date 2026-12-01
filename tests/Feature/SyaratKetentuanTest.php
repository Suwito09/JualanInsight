<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Syarat & Ketentuan v1.0 (1 Des 2026): dokumen publik seperti perusahaan
 * profesional, wajib dicentang sebelum mendaftar.
 */
class SyaratKetentuanTest extends TestCase
{
    use RefreshDatabase;

    private function daftar(array $tambahan = []): \Illuminate\Testing\TestResponse
    {
        return $this->post('/register', array_merge([
            'name' => 'Warung Syarat',
            'email' => 'syarat@gmail.com',
            'password' => 'demo1234',
            'password_confirmation' => 'demo1234',
        ], $tambahan));
    }

    public function test_syarat_ketentuan_disajikan_sebagai_dokumen_pdf(): void
    {
        // Bos (1 Des 2026): tampilannya harus berupa dokumen PDF saja,
        // seperti perusahaan profesional — bukan halaman HTML.
        $this->assertFileExists(public_path('syarat-ketentuan.pdf'));

        $response = $this->get('/syarat-ketentuan');
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Syarat-dan-Ketentuan-JualanInsight-v1.0.pdf', $response->headers->get('Content-Disposition'));

        // BinaryFileResponse mengalirkan berkas saat dikirim, jadi isinya
        // diperiksa dari berkasnya langsung, bukan dari respons tes.
        $isi = file_get_contents(public_path('syarat-ketentuan.pdf'));
        $this->assertStringStartsWith('%PDF', $isi);
    }

    public function test_form_daftar_menampilkan_checkbox_persetujuan(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('setuju_syarat', false)
            ->assertSee('Syarat & Ketentuan')
            ->assertSee(route('syarat-ketentuan'), false);
    }

    public function test_daftar_tanpa_centang_syarat_ditolak(): void
    {
        $this->daftar()
            ->assertSessionHasErrors('setuju_syarat');
        $this->assertSame(0, User::count());
    }

    public function test_daftar_dengan_centang_syarat_diterima_dan_dicatat(): void
    {
        $this->daftar(['setuju_syarat' => '1'])
            ->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'syarat@gmail.com')->firstOrFail();
        $this->assertNotNull($user->terms_accepted_at);

        $audit = AuditLog::where('user_id', $user->id)->where('aksi', 'registrasi')->firstOrFail();
        $this->assertStringContainsString('Syarat & Ketentuan v1.0', $audit->detail);
    }

    public function test_footer_memuat_tautan_syarat_ketentuan(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Syarat & Ketentuan')
            ->assertSee(route('syarat-ketentuan'), false);
    }
}
