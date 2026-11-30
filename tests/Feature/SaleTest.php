<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleTest extends TestCase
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

    public function test_admin_daftar_transaksi_tanpa_tombol_catat_dan_ada_kolom_toko(): void
    {
        $this->actingAs($this->admin())->get('/transaksi')
            ->assertOk()
            ->assertSee('Toko')
            ->assertSee('Unduh CSV')
            ->assertDontSee('Catat Transaksi');
    }

    public function test_tambah_transaksi_mengurangi_stok(): void
    {
        $produk = Product::where('nama', 'Gula Pasir 1 kg')->firstOrFail();
        $stokAwal = $produk->stok;

        $this->actingAs($this->owner())->post('/transaksi', [
            'product_id' => $produk->id,
            'jumlah' => 2,
            'channel' => 'offline',
            'sold_at' => now()->format('Y-m-d\TH:i'),
        ])->assertRedirect('/transaksi');

        $this->assertSame($stokAwal - 2, $produk->fresh()->stok);
        $this->assertSame(1, Sale::where('product_id', $produk->id)
            ->where('jumlah', 2)->whereDate('sold_at', now()->toDateString())->count());
    }

    public function test_transaksi_melebihi_stok_ditolak(): void
    {
        $produk = Product::where('nama', 'Beras Premium 5 kg')->firstOrFail();
        $stokAwal = $produk->stok;

        $this->actingAs($this->owner())->post('/transaksi', [
            'product_id' => $produk->id,
            'jumlah' => $stokAwal + 10,
            'channel' => 'offline',
            'sold_at' => now()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('jumlah');

        $this->assertSame($stokAwal, $produk->fresh()->stok);
    }

    public function test_export_csv_mengembalikan_file_csv(): void
    {
        $response = $this->actingAs($this->owner())->get('/transaksi/export.csv');
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $isi = $response->streamedContent();
        $this->assertStringContainsString('Tanggal,Jam,Produk', $isi);
        $this->assertStringContainsString('Beras Premium 5 kg', $isi);
    }

    public function test_guest_tidak_bisa_membuka_form_transaksi(): void
    {
        $this->get('/transaksi/tambah')->assertRedirect('/login');
    }

    public function test_daftar_transaksi_bisa_difilter_produk(): void
    {
        $produk = Product::where('nama', 'Mie Instan')->firstOrFail();
        $response = $this->actingAs($this->owner())->get('/transaksi?produk=' . $produk->id);
        $response->assertOk()->assertSee('Mie Instan');
    }
}
