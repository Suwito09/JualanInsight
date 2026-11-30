<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Audit alur end-to-end seperti warung baru: daftar → verifikasi email →
 * dashboard → onboarding → tambah produk → catat penjualan → insight →
 * keluar → masuk lagi. Satu langkah gagal = ada bug alur.
 */
class AlurTest extends TestCase
{
    use RefreshDatabase;

    public function test_alur_lengkap_warung_baru(): void
    {
        // 1. Daftar.
        $this->get('/register')->assertOk();
        $this->post('/register', [
            'name' => 'Warung Alur',
            'email' => 'alur@gmail.com',
            'password' => 'demo1234',
            'password_confirmation' => 'demo1234',
            'setuju_syarat' => '1',
            'nama_toko' => 'Warung Alur Jaya',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'alur@gmail.com')->firstOrFail();
        $store = Store::where('owner_id', $user->id)->firstOrFail();
        $this->assertSame('Warung Alur Jaya', $store->nama);
        $this->assertSame(Store::STATUS_TRIAL, $store->status);
        $this->assertCount(5, Product::where('store_id', $store->id)->get());

        // 2. Belum verifikasi: root mengalihkan ke dashboard, dashboard
        // menolak dan mengalihkan ke notice verifikasi.
        $this->get('/')->assertRedirect(route('home'));
        $this->get('/dashboard')->assertRedirect(route('verification.notice'));

        // 3. Verifikasi email lewat link bertanda tangan.
        $url = URL::signedRoute('verification.verify', [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);
        $this->get($url)->assertRedirect('/');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        // 4. Dashboard terbuka, banner onboarding muncul.
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Lanjutkan onboarding');

        // 5. Onboarding: langkah 1 selesai (5 produk contoh), 2-3 belum.
        $this->get('/onboarding')
            ->assertOk()
            ->assertSee('1 dari 3 langkah selesai');

        // 6. Tambah produk sendiri.
        $this->post('/produk', [
            'nama' => 'Kopi Gula Aren',
            'kategori' => 'Minuman',
            'harga' => 8000,
            'stok' => 10,
        ])->assertRedirect();
        $kopi = Product::where('nama', 'Kopi Gula Aren')->firstOrFail();
        $this->assertSame($store->id, $kopi->store_id);

        // 7. Form transaksi hanya menampilkan produk toko sendiri.
        $beras = Product::where('store_id', $store->id)->where('nama', 'Beras Premium 5 kg')->firstOrFail();
        $this->get('/transaksi/tambah')
            ->assertOk()
            ->assertSee('Beras Premium 5 kg')
            ->assertSee('Kopi Gula Aren');

        // 8. Catat penjualan pertama: stok berkurang 20 → 18.
        $this->post('/transaksi', [
            'product_id' => $beras->id,
            'jumlah' => 2,
            'channel' => 'offline',
            'sold_at' => now()->toDateTimeString(),
        ])->assertRedirect(route('sales.index'));
        $this->assertSame(18, $beras->fresh()->stok);
        $this->assertSame(125000, $beras->fresh()->omzet(now()->toDateString(), now()->toDateString()));

        // 9. Insight muncul dari data nyata.
        $this->get('/insight')
            ->assertOk()
            ->assertSee('Insight Otomatis dari Data');

        // 10. Onboarding lengkap, banner dashboard hilang.
        $this->get('/onboarding')
            ->assertOk()
            ->assertSee('3 dari 3 langkah selesai');
        $this->get('/dashboard')->assertOk()->assertDontSee('Lanjutkan onboarding');

        // 11. Keluar lalu masuk lagi. Tamu melihat landing di root.
        $this->post('/logout')->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Coba 14 Hari Gratis');
        $this->get('/dashboard')->assertRedirect(route('login'));
        // Login kembali ke halaman yang tadi dituju (intended = /dashboard).
        $this->post('/login', [
            'email' => 'alur@gmail.com',
            'password' => 'demo1234',
        ])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk();
    }

    public function test_daftar_email_sama_ditolak_tanpa_toko_ganda(): void
    {
        $this->post('/register', [
            'name' => 'Satu',
            'email' => 'ganda@gmail.com',
            'password' => 'demo1234',
            'password_confirmation' => 'demo1234',
            'setuju_syarat' => '1',
        ])->assertRedirect(route('verification.notice'));

        // Keluar dulu: pengguna login tidak bisa membuka form daftar
        // (middleware guest mengalihkan ke dashboard).
        $this->post('/logout');

        $this->post('/register', [
            'name' => 'Dua',
            'email' => 'ganda@gmail.com',
            'password' => 'demo1234',
            'password_confirmation' => 'demo1234',
            'setuju_syarat' => '1',
        ])->assertSessionHasErrors('email');

        $this->assertSame(1, User::where('email', 'ganda@gmail.com')->count());
        $this->assertSame(1, Store::count());
    }

    public function test_login_password_salah_ditolak(): void
    {
        $this->post('/register', [
            'name' => 'Warung Login',
            'email' => 'login@gmail.com',
            'password' => 'demo1234',
            'password_confirmation' => 'demo1234',
            'setuju_syarat' => '1',
        ]);
        $this->post('/logout');

        $this->post('/login', [
            'email' => 'login@gmail.com',
            'password' => 'salah123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
