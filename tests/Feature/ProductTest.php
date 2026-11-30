<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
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

    private function admin(): User
    {
        return User::where('email', 'admin@demo.local')->firstOrFail();
    }

    public function test_admin_daftar_produk_hanya_lihat_tanpa_tombol_tulis(): void
    {
        // Admin melihat semua toko (read-only): tanpa tombol tulis,
        // dengan kolom Toko supaya jelas milik toko mana.
        $this->actingAs($this->admin())->get('/produk')
            ->assertOk()
            ->assertSee('dari semua toko')
            ->assertSee('Toko Kelontong Demo')
            ->assertDontSee('Tambah Produk')
            ->assertDontSee('Impor CSV')
            ->assertDontSee('Edit')
            ->assertDontSee('Hapus');
    }

    public function test_admin_detail_produk_tanpa_tombol_tulis(): void
    {
        $produk = Product::where('nama', 'Gula Pasir 1 kg')->firstOrFail();

        $this->actingAs($this->admin())->get('/produk/' . $produk->id)
            ->assertOk()
            ->assertSee('Toko Kelontong Demo')
            ->assertDontSee('Edit Produk')
            ->assertDontSee('Hapus');
    }

    public function test_edit_produk_berhasil_mengubah_data(): void
    {
        $produk = Product::where('nama', 'Gula Pasir 1 kg')->firstOrFail();

        $this->actingAs($this->owner())->put('/produk/' . $produk->id, [
            'nama' => 'Gula Pasir 1 kg',
            'kategori' => 'Sembako',
            'harga' => 19000,
            'stok' => 25,
            'aktif' => '1',
        ])->assertRedirect('/produk/' . $produk->id);

        $produk->refresh();
        $this->assertSame(19000, $produk->harga);
        $this->assertSame(25, $produk->stok);
        $this->assertTrue($produk->aktif);
    }

    public function test_edit_dengan_harga_tidak_valid_ditolak(): void
    {
        $produk = Product::where('nama', 'Gula Pasir 1 kg')->firstOrFail();
        $hargaAwal = $produk->harga;

        $this->actingAs($this->owner())->put('/produk/' . $produk->id, [
            'nama' => 'Gula Pasir 1 kg',
            'kategori' => 'Sembako',
            'harga' => 50, // di bawah minimum Rp100
            'stok' => 25,
            'aktif' => '1',
        ])->assertSessionHasErrors('harga');

        $this->assertSame($hargaAwal, $produk->fresh()->harga);
    }

    public function test_hapus_produk_tanpa_riwayat_penjualan_berhasil(): void
    {
        // Hari 1-2 SaaS: produk baru harus milik toko owner yang menghapusnya.
        $produk = Product::create([
            'store_id' => $this->owner()->store_id,
            'nama' => 'Produk Coba Hapus',
            'kategori' => 'Lainnya',
            'harga' => 5000,
            'stok' => 0,
        ]);
        $this->assertFalse($produk->punyaRiwayat());

        $this->actingAs($this->owner())->delete('/produk/' . $produk->id)
            ->assertRedirect('/produk');

        $this->assertNull(Product::find($produk->id));
    }

    public function test_hapus_produk_dengan_riwayat_penjualan_ditolak(): void
    {
        $produk = Product::where('nama', 'Beras Premium 5 kg')->firstOrFail();
        $this->assertTrue($produk->punyaRiwayat());

        $this->actingAs($this->owner())->delete('/produk/' . $produk->id)
            ->assertSessionHasErrors('hapus');

        // Produk tetap ada — tidak terhapus.
        $this->assertNotNull(Product::find($produk->id));
    }

    public function test_produk_nonaktif_tidak_muncul_di_tambah_transaksi_tapi_riwayat_tetap_ada(): void
    {
        $produk = Product::where('nama', 'Beras Premium 5 kg')->firstOrFail();
        $jumlahRiwayat = Sale::where('product_id', $produk->id)->count();
        $this->assertGreaterThan(0, $jumlahRiwayat);

        // Nonaktifkan lewat toggle.
        $this->actingAs($this->owner())->post('/produk/' . $produk->id . '/toggle-aktif')
            ->assertRedirect();
        $this->assertFalse($produk->fresh()->aktif);

        // Tidak muncul di dropdown pilih produk pada form tambah transaksi.
        // (Nama produk memang masih bisa muncul di pesan sukses "dinonaktifkan"
        // di atas halaman — yang dicek di sini adalah opsi <option>-nya.)
        $this->actingAs($this->owner())->get('/transaksi/tambah')
            ->assertOk()
            ->assertDontSee('<option value="' . $produk->id . '"', false);

        // Mencatat transaksi untuk produk nonaktif ditolak.
        $this->actingAs($this->owner())->post('/transaksi', [
            'product_id' => $produk->id,
            'jumlah' => 1,
            'channel' => 'offline',
            'sold_at' => now()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('product_id');

        // Riwayat penjualan tetap ada dan halaman detail tetap bisa dibuka.
        $this->assertSame($jumlahRiwayat, Sale::where('product_id', $produk->id)->count());
        $this->actingAs($this->owner())->get('/produk/' . $produk->id)
            ->assertOk()
            ->assertSee('Nonaktif');

        // Aktifkan kembali — produk bisa dijual lagi.
        $this->actingAs($this->owner())->post('/produk/' . $produk->id . '/toggle-aktif');
        $this->assertTrue($produk->fresh()->aktif);
    }

    public function test_guest_tidak_bisa_akses_edit_dan_hapus_produk(): void
    {
        $produk = Product::where('nama', 'Gula Pasir 1 kg')->firstOrFail();

        $this->get('/produk/' . $produk->id . '/edit')->assertRedirect('/login');
        $this->put('/produk/' . $produk->id, [
            'nama' => 'Diubah',
            'kategori' => 'Sembako',
            'harga' => 19000,
            'stok' => 25,
        ])->assertRedirect('/login');
        $this->delete('/produk/' . $produk->id)->assertRedirect('/login');

        $this->assertSame('Gula Pasir 1 kg', $produk->fresh()->nama);
    }

    public function test_halaman_daftar_produk_menampilkan_tombol_edit_dan_hapus(): void
    {
        $this->actingAs($this->owner())->get('/produk')
            ->assertOk()
            ->assertSee('Edit')
            ->assertSee('Hapus')
            ->assertSee('Gula Pasir 1 kg');
    }

    public function test_barcode_bisa_disimpan_dan_unik_per_toko(): void
    {
        $this->actingAs($this->owner())->post('/produk', [
            'nama' => 'Beras Premium 5 kg', 'barcode' => '8991234567890',
            'kategori' => 'Sembako', 'harga' => 62500, 'stok' => 10,
        ])->assertRedirect();

        $this->assertDatabaseHas('products', ['nama' => 'Beras Premium 5 kg', 'barcode' => '8991234567890']);

        // Barcode yang sama di toko yang sama ditolak.
        $this->actingAs($this->owner())->post('/produk', [
            'nama' => 'Beras Medium 5 kg', 'barcode' => '8991234567890',
            'kategori' => 'Sembako', 'harga' => 55000, 'stok' => 5,
        ])->assertSessionHasErrors('barcode');
    }

    public function test_barcode_yang_sama_boleh_dipakai_toko_lain(): void
    {
        $this->actingAs($this->owner())->post('/produk', [
            'nama' => 'Beras Premium 5 kg', 'barcode' => '8991234567890',
            'kategori' => 'Sembako', 'harga' => 62500, 'stok' => 10,
        ])->assertRedirect();

        $pemilikLain = \App\Models\User::factory()->create(['role' => 'owner']);
        $tokoLain = \App\Models\Store::create([
            'nama' => 'Warung Lain', 'owner_id' => $pemilikLain->id,
            'status' => \App\Models\Store::STATUS_TRIAL,
            'plan' => \App\Models\Store::PLAN_TRIAL,
            'trial_ends_at' => now()->addDays(14),
        ]);
        $pemilikLain->update(['store_id' => $tokoLain->id]);

        $this->actingAs($pemilikLain)->post('/produk', [
            'nama' => 'Beras Premium 5 kg', 'barcode' => '8991234567890',
            'kategori' => 'Sembako', 'harga' => 62500, 'stok' => 10,
        ])->assertRedirect();

        $this->assertDatabaseHas('products', [
            'store_id' => $tokoLain->id, 'nama' => 'Beras Premium 5 kg', 'barcode' => '8991234567890',
        ]);
    }
}
