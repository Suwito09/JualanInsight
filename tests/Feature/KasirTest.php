<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KasirTest extends TestCase
{
    use RefreshDatabase;

    private function buatToko(): array
    {
        $pemilik = User::factory()->create(['role' => 'owner']);
        $toko = Store::create([
            'nama' => 'Warung Tes', 'owner_id' => $pemilik->id,
            'status' => Store::STATUS_TRIAL,
            'plan' => Store::PLAN_TRIAL,
            'trial_ends_at' => now()->addDays(14),
        ]);
        $pemilik->update(['store_id' => $toko->id]);

        return [$pemilik, $toko];
    }

    private function buatProduk(Store $toko, string $nama, int $harga, int $stok, ?string $barcode = null): Product
    {
        return Product::create([
            'store_id' => $toko->id, 'nama' => $nama, 'barcode' => $barcode,
            'kategori' => 'Sembako', 'harga' => $harga, 'stok' => $stok, 'aktif' => true,
        ]);
    }

    public function test_guest_dialihkan_ke_login(): void
    {
        $this->get('/kasir')->assertRedirect('/login');
        $this->post('/kasir/bayar')->assertRedirect('/login');
    }

    public function test_admin_tidak_bisa_memakai_kasir(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/kasir')->assertForbidden();
        $this->actingAs($admin)->post('/kasir/bayar', ['items' => []])->assertForbidden();
    }

    public function test_owner_melihat_halaman_kasir_dengan_produk_dan_barcode(): void
    {
        [$pemilik, $toko] = $this->buatToko();
        $this->buatProduk($toko, 'Beras Premium 5 kg', 62500, 10, '8991234567890');

        $this->actingAs($pemilik)->get('/kasir')
            ->assertOk()
            ->assertSee('Kasir')
            ->assertSee('Beras Premium 5 kg')
            ->assertSee('8991234567890');
    }

    public function test_bayar_membuat_penjualan_mengurangi_stok_dan_menampilkan_struk(): void
    {
        [$pemilik, $toko] = $this->buatToko();
        $beras = $this->buatProduk($toko, 'Beras Premium 5 kg', 62500, 10);
        $minyak = $this->buatProduk($toko, 'Minyak Goreng 2 L', 38000, 5);

        $response = $this->actingAs($pemilik)->post('/kasir/bayar', [
            'items' => [
                ['product_id' => $beras->id, 'jumlah' => 2],
                ['product_id' => $minyak->id, 'jumlah' => 1],
            ],
            'metode_bayar' => 'tunai',
            'tunai_diterima' => 200000,
        ]);

        $response->assertRedirect();
        $sales = Sale::all();
        $this->assertCount(2, $sales);
        $kode = $sales->first()->kode_struk;
        $this->assertNotNull($kode);
        $this->assertStringStartsWith('STR-', $kode);
        $this->assertTrue($sales->every(fn ($s) => $s->kode_struk === $kode));
        $this->assertTrue($sales->every(fn ($s) => $s->metode_bayar === 'tunai' && $s->tunai_diterima === 200000));
        $this->assertTrue($sales->every(fn ($s) => $s->channel === 'offline'));
        $this->assertEquals(8, $beras->fresh()->stok);
        $this->assertEquals(4, $minyak->fresh()->stok);

        // Struk menampilkan semua item, total, kembalian, dan cap LUNAS.
        $this->actingAs($pemilik)->get(route('kasir.struk', $kode))
            ->assertOk()
            ->assertSee('Beras Premium 5 kg')
            ->assertSee('Minyak Goreng 2 L')
            ->assertSee('Rp163.000')
            ->assertSee('Rp37.000')
            ->assertSee('LUNAS');
    }

    public function test_bayar_tunai_kurang_ditolak_dan_tidak_membuat_penjualan(): void
    {
        [$pemilik, $toko] = $this->buatToko();
        $beras = $this->buatProduk($toko, 'Beras Premium 5 kg', 62500, 10);

        $this->actingAs($pemilik)->post('/kasir/bayar', [
            'items' => [['product_id' => $beras->id, 'jumlah' => 2]],
            'metode_bayar' => 'tunai',
            'tunai_diterima' => 100000,
        ])->assertSessionHasErrors('tunai_diterima');

        $this->assertCount(0, Sale::all());
        $this->assertEquals(10, $beras->fresh()->stok);
    }

    public function test_bayar_stok_tidak_cukup_ditolak_dan_stok_tidak_berubah(): void
    {
        [$pemilik, $toko] = $this->buatToko();
        $beras = $this->buatProduk($toko, 'Beras Premium 5 kg', 62500, 2);

        $this->actingAs($pemilik)->post('/kasir/bayar', [
            'items' => [['product_id' => $beras->id, 'jumlah' => 3]],
            'metode_bayar' => 'tunai',
            'tunai_diterima' => 500000,
        ])->assertSessionHasErrors('items');

        $this->assertCount(0, Sale::all());
        $this->assertEquals(2, $beras->fresh()->stok);
    }

    public function test_bayar_produk_toko_lain_ditolak_403(): void
    {
        [$pemilik, $toko] = $this->buatToko();
        [$pemilikLain, $tokoLain] = $this->buatToko();
        $produkLain = $this->buatProduk($tokoLain, 'Gula Pasir 1 kg', 17500, 10);

        $this->actingAs($pemilik)->post('/kasir/bayar', [
            'items' => [['product_id' => $produkLain->id, 'jumlah' => 1]],
            'metode_bayar' => 'tunai',
            'tunai_diterima' => 50000,
        ])->assertForbidden();

        $this->assertCount(0, Sale::all());
    }

    public function test_bayar_qris_tanpa_uang_tunai_berhasil(): void
    {
        [$pemilik, $toko] = $this->buatToko();
        $beras = $this->buatProduk($toko, 'Beras Premium 5 kg', 62500, 10);

        $response = $this->actingAs($pemilik)->post('/kasir/bayar', [
            'items' => [['product_id' => $beras->id, 'jumlah' => 1]],
            'metode_bayar' => 'qris',
        ]);

        $response->assertRedirect();
        $sale = Sale::first();
        $this->assertEquals('qris', $sale->metode_bayar);
        $this->assertNull($sale->tunai_diterima);
    }

    public function test_baris_produk_yang_sama_digabung_jadi_satu_penjualan(): void
    {
        [$pemilik, $toko] = $this->buatToko();
        $beras = $this->buatProduk($toko, 'Beras Premium 5 kg', 62500, 10);

        $this->actingAs($pemilik)->post('/kasir/bayar', [
            'items' => [
                ['product_id' => $beras->id, 'jumlah' => 1],
                ['product_id' => $beras->id, 'jumlah' => 2],
            ],
            'metode_bayar' => 'tunai',
            'tunai_diterima' => 200000,
        ])->assertRedirect();

        $this->assertCount(1, Sale::all());
        $this->assertEquals(3, Sale::first()->jumlah);
        $this->assertEquals(7, $beras->fresh()->stok);
    }

    public function test_toko_dibekukan_tidak_bisa_bayar_di_kasir(): void
    {
        [$pemilik, $toko] = $this->buatToko();
        $beras = $this->buatProduk($toko, 'Beras Premium 5 kg', 62500, 10);
        $toko->update(['status' => Store::STATUS_DIBEKUKAN]);

        $this->actingAs($pemilik)->post('/kasir/bayar', [
            'items' => [['product_id' => $beras->id, 'jumlah' => 1]],
            'metode_bayar' => 'tunai',
            'tunai_diterima' => 100000,
        ])->assertSessionHasErrors('toko');

        $this->assertCount(0, Sale::all());
    }

    public function test_struk_toko_lain_tidak_bisa_dibuka(): void
    {
        [$pemilik, $toko] = $this->buatToko();
        $beras = $this->buatProduk($toko, 'Beras Premium 5 kg', 62500, 10);
        $this->actingAs($pemilik)->post('/kasir/bayar', [
            'items' => [['product_id' => $beras->id, 'jumlah' => 1]],
            'metode_bayar' => 'tunai',
            'tunai_diterima' => 100000,
        ]);
        $kode = Sale::first()->kode_struk;

        [$pemilikLain] = $this->buatToko();
        $this->actingAs($pemilikLain)->get(route('kasir.struk', $kode))->assertNotFound();
    }

    public function test_penjualan_kasir_masuk_ke_dashboard(): void
    {
        [$pemilik, $toko] = $this->buatToko();
        $beras = $this->buatProduk($toko, 'Beras Premium 5 kg', 62500, 10);
        $this->actingAs($pemilik)->post('/kasir/bayar', [
            'items' => [['product_id' => $beras->id, 'jumlah' => 2]],
            'metode_bayar' => 'tunai',
            'tunai_diterima' => 200000,
        ]);

        $this->actingAs($pemilik)->get('/dashboard?periode=30')
            ->assertOk()
            ->assertSee('Rp125.000');
    }

    public function test_kontrol_jumlah_dan_radio_tidak_tertimpa_di_hp(): void
    {
        // Regresi dari screenshot bos 30 Nov 2026: angka jumlah tertutup
        // tombol − / + yang melipat, dan radio cara bayar jadi oval
        // selebar layar karena kena gaya input teks.
        [$pemilik, $toko] = $this->buatToko();
        $this->buatProduk($toko, 'Beras Premium 5 kg', 62500, 10);

        $this->actingAs($pemilik)->get('/kasir')
            ->assertOk()
            ->assertSee('kasir-jumlah')
            ->assertSee('kasir-angka')
            ->assertSee('kasir-qty');

        $css = file_get_contents(public_path('css/app.css'));
        $this->assertStringContainsString('input[type="radio"]', $css);
        $this->assertStringContainsString('.kasir-jumlah', $css);
    }
}
