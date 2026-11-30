<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatasPaketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function owner(): User
    {
        return User::where('email', 'owner@demo.local')->firstOrFail();
    }

    /** Tambah produk langsung ke database sampai toko punya $target produk. */
    private function isiProdukSampai(Store $store, int $target): void
    {
        $sudah = $store->jumlahProduk();
        $rows = [];
        for ($i = $sudah; $i < $target; $i++) {
            $rows[] = [
                'store_id' => $store->id,
                'nama' => 'Produk Isi ' . ($i + 1),
                'kategori' => 'Lainnya',
                'harga' => 5000,
                'stok' => 1,
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        if ($rows) {
            Product::insert($rows);
        }
    }

    public function test_trial_ditolak_produk_ke_51_dengan_pesan_upgrade(): void
    {
        $owner = $this->owner();
        $this->isiProdukSampai($owner->store, 50);

        $this->actingAs($owner)->post('/produk', [
            'nama' => 'Produk Ke-51',
            'kategori' => 'Lainnya',
            'harga' => 5000,
            'stok' => 1,
        ])->assertSessionHasErrors('batas');

        $this->assertSame(50, $owner->store->jumlahProduk());
        $this->assertDatabaseMissing('products', ['nama' => 'Produk Ke-51']);
    }

    public function test_trial_boleh_tambah_sampai_50(): void
    {
        $owner = $this->owner();
        $this->isiProdukSampai($owner->store, 49);

        $this->actingAs($owner)->post('/produk', [
            'nama' => 'Produk Ke-50',
            'kategori' => 'Lainnya',
            'harga' => 5000,
            'stok' => 1,
        ])->assertRedirect();

        $this->assertSame(50, $owner->store->jumlahProduk());
    }

    public function test_pro_tanpa_batas_produk(): void
    {
        $owner = $this->owner();
        $owner->store->update(['plan' => Store::PLAN_PRO]);
        $this->isiProdukSampai($owner->store, 50);

        $this->actingAs($owner)->post('/produk', [
            'nama' => 'Produk Ke-51 Pro',
            'kategori' => 'Lainnya',
            'harga' => 5000,
            'stok' => 1,
        ])->assertRedirect();

        $this->assertSame(51, $owner->store->fresh()->jumlahProduk());
    }

    public function test_banner_upgrade_muncul_saat_hampir_dan_sudah_penuh(): void
    {
        $owner = $this->owner();

        $this->isiProdukSampai($owner->store, 40);
        $this->actingAs($owner)->get('/produk')
            ->assertOk()
            ->assertSee('hampir penuh')
            ->assertSee('40 dari 50 produk');

        $this->isiProdukSampai($owner->store, 50);
        $this->actingAs($owner)->get('/dashboard')
            ->assertOk()
            ->assertSee('sudah penuh');
    }

    public function test_batas_pengguna_trial_1_pro_3(): void
    {
        $store = $this->owner()->store;

        $this->assertSame(1, $store->batasPengguna());
        $this->assertFalse($store->bolehTambahPengguna());

        $store->update(['plan' => Store::PLAN_PRO]);
        $this->assertSame(3, $store->fresh()->batasPengguna());
        $this->assertTrue($store->fresh()->bolehTambahPengguna());
    }
}
