<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    /** Daftar lewat HTTP seperti warung baru, lalu verifikasi emailnya. */
    private function daftarTokoBaru(): User
    {
        $this->post('/register', [
            'name' => 'Warung Baru',
            'email' => 'baru@gmail.com',
            'password' => 'demo1234',
            'password_confirmation' => 'demo1234',
            'setuju_syarat' => '1',
            'nama_toko' => 'Warung Baru Jaya',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'baru@gmail.com')->firstOrFail();
        $user->markEmailAsVerified();

        return $user;
    }

    public function test_register_membuat_5_produk_contoh(): void
    {
        $user = $this->daftarTokoBaru();
        $store = $user->fresh()->store;
        $this->assertNotNull($store);
        $this->assertSame(Store::STATUS_TRIAL, $store->status);

        $produks = Product::where('store_id', $store->id)->orderBy('nama')->get();
        $this->assertCount(5, $produks);
        $this->assertSame(
            ['Air Mineral 600 ml', 'Beras Premium 5 kg', 'Gula Pasir 1 kg', 'Mie Instan', 'Minyak Goreng 2 L'],
            $produks->pluck('nama')->all()
        );
        $this->assertSame(62500, Product::where('store_id', $store->id)->where('nama', 'Beras Premium 5 kg')->first()->harga);
        $this->assertSame(4000, Product::where('store_id', $store->id)->where('nama', 'Mie Instan')->first()->harga);
    }

    public function test_onboarding_menampilkan_3_langkah_dengan_produk_selesai(): void
    {
        $user = $this->daftarTokoBaru();

        $this->actingAs($user)->get('/onboarding')
            ->assertOk()
            ->assertSee('Mulai berjualan')
            ->assertSee('1 dari 3 langkah selesai')
            ->assertSee('Produkmu sudah siap')
            ->assertSee('Catat penjualan pertamamu')
            ->assertSee('Lihat insight pertamamu')
            ->assertSee('Beras, Minyak, Gula, Mie, Air Mineral');
    }

    public function test_onboarding_lengkap_setelah_penjualan_pertama(): void
    {
        $user = $this->daftarTokoBaru();
        $beras = Product::where('store_id', $user->store_id)->where('nama', 'Beras Premium 5 kg')->firstOrFail();

        $this->actingAs($user)->post('/transaksi', [
            'product_id' => $beras->id,
            'jumlah' => 2,
            'channel' => 'offline',
            'sold_at' => now()->toDateTimeString(),
        ])->assertRedirect();

        $this->actingAs($user)->get('/onboarding')
            ->assertOk()
            ->assertSee('3 dari 3 langkah selesai')
            ->assertSee('Onboarding selesai');
    }

    public function test_dashboard_banner_hilang_setelah_onboarding_selesai(): void
    {
        $user = $this->daftarTokoBaru();

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Lanjutkan onboarding');

        $beras = Product::where('store_id', $user->store_id)->where('nama', 'Beras Premium 5 kg')->firstOrFail();
        $this->actingAs($user)->post('/transaksi', [
            'product_id' => $beras->id,
            'jumlah' => 1,
            'channel' => 'offline',
            'sold_at' => now()->toDateTimeString(),
        ])->assertRedirect();

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Lanjutkan onboarding');
    }
}
