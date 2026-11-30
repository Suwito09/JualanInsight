<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImporCsvTest extends TestCase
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

    private function csv(array $rows): UploadedFile
    {
        $isi = "nama,kategori,harga,stok\n";
        foreach ($rows as $r) {
            $isi .= implode(',', $r) . "\n";
        }

        return UploadedFile::fake()->createWithContent('produk.csv', $isi);
    }

    public function test_template_csv_bisa_diunduh(): void
    {
        $this->actingAs($this->owner())->get('/produk/template.csv')
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename="template-produk.csv"')
            ->assertSee('nama,kategori,harga,stok', false);
    }

    public function test_impor_20_produk_berhasil(): void
    {
        $rows = [];
        for ($i = 1; $i <= 20; $i++) {
            $rows[] = ["Produk Impor $i", 'Sembako', (string) (1000 * $i), '10'];
        }

        $this->actingAs($this->owner())->post('/produk/impor', ['file' => $this->csv($rows)])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertSame(32, Product::where('store_id', $this->owner()->store_id)->count());
        $this->assertDatabaseHas('products', ['nama' => 'Produk Impor 20', 'harga' => 20000, 'stok' => 10]);
    }

    public function test_baris_rusak_dilewati_dengan_alasan(): void
    {
        $rows = [
            ['', 'Sembako', '5000', '5'],                    // nama kosong
            ['Harga Rusak', 'Sembako', 'abc', '5'],          // harga tidak valid
            ['Stok Rusak', 'Sembako', '5000', '1.5'],        // stok bukan bulat
            ['Beras Premium 5 kg', 'Sembako', '62500', '5'], // sudah ada
            ['Produk Bagus', 'Sembako', '7000', '8'],         // valid
        ];

        $res = $this->actingAs($this->owner())->post('/produk/impor', ['file' => $this->csv($rows)]);
        $res->assertRedirect()->assertSessionHas('sukses');
        $hasil = session('hasil_impor');
        $this->assertSame(1, $hasil['berhasil']);
        $this->assertCount(4, $hasil['dilewati']);
        $this->assertDatabaseHas('products', ['nama' => 'Produk Bagus']);
        $this->assertSame(13, Product::where('store_id', $this->owner()->store_id)->count());
    }

    public function test_impor_menghormati_batas_paket_trial(): void
    {
        $owner = $this->owner();
        // Isi toko sampai 48 produk (seed sudah 12).
        $rows = [];
        for ($i = 1; $i <= 36; $i++) {
            $rows[] = [
                'store_id' => $owner->store_id,
                'nama' => "Produk Isi $i",
                'kategori' => 'Lainnya',
                'harga' => 5000,
                'stok' => 1,
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        Product::insert($rows);
        $this->assertSame(48, $owner->store->jumlahProduk());

        $impor = [];
        for ($i = 1; $i <= 5; $i++) {
            $impor[] = ["Produk Baru $i", 'Sembako', '5000', '5'];
        }

        $this->actingAs($owner)->post('/produk/impor', ['file' => $this->csv($impor)])
            ->assertRedirect();

        $hasil = session('hasil_impor');
        $this->assertSame(2, $hasil['berhasil']);
        $this->assertCount(3, $hasil['dilewati']);
        $this->assertStringContainsString('Batas paket', $hasil['dilewati'][0]['alasan']);
        $this->assertSame(50, $owner->store->fresh()->jumlahProduk());
    }

    public function test_tamu_tidak_bisa_impor(): void
    {
        $this->get('/produk/impor')->assertRedirect('/login');
        $this->post('/produk/impor', ['file' => $this->csv([['X', 'Y', '1', '1']])])->assertRedirect('/login');
    }
}
