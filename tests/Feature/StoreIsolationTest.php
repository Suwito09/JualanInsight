<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Store;
use App\Models\User;
use App\Services\InsightService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Hari 1-2 SaaS: data satu toko tidak boleh bocor ke toko lain.
 * Toko A = toko demo dari seeder (owner@demo.local).
 * Toko B = toko kedua yang dibuat manual di test.
 */
class StoreIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function ownerA(): User
    {
        return User::where('email', 'owner@demo.local')->firstOrFail();
    }

    private function buatTokoB(): array
    {
        // Catatan: User::create mengabaikan email_verified_at karena tidak
        // fillable (seeder bisa karena seeder jalan tanpa guard). Di test,
        // verifikasi harus lewat markEmailAsVerified().
        $ownerB = User::create([
            'name' => 'Pemilik Toko B',
            'email' => 'owner-b@demo.local',
            'password' => Hash::make('demo1234'),
            'role' => 'owner',
        ]);
        $ownerB->markEmailAsVerified();
        $storeB = Store::create([
            'nama' => 'Toko B',
            'owner_id' => $ownerB->id,
            'status' => Store::STATUS_TRIAL,
            'plan' => Store::PLAN_TRIAL,
            'trial_ends_at' => now()->addDays(14),
        ]);
        $ownerB->update(['store_id' => $storeB->id]);

        $produkB = Product::create([
            'store_id' => $storeB->id,
            'nama' => 'Produk Rahasia Toko B',
            'kategori' => 'Sembako',
            'harga' => 10000,
            'stok' => 10,
        ]);

        return [$ownerB, $storeB, $produkB];
    }

    public function test_daftar_membuat_toko_trial_14_hari(): void
    {
        $this->post('/register', [
            'name' => 'Budi',
            'nama_toko' => 'Warung Budi',
            'email' => 'budi@gmail.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'setuju_syarat' => '1',
        ])->assertRedirect('/email/verify');

        $user = User::where('email', 'budi@gmail.com')->firstOrFail();
        $this->assertNotNull($user->store_id);
        $store = $user->store;
        $this->assertSame('Warung Budi', $store->nama);
        $this->assertSame(Store::STATUS_TRIAL, $store->status);
        $this->assertNotNull($store->trial_ends_at);
        $this->assertSame($user->id, $store->owner_id);
    }

    public function test_daftar_tanpa_nama_toko_memakai_nama_pemilik(): void
    {
        $this->post('/register', [
            'name' => 'Sari',
            'email' => 'sari@gmail.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'setuju_syarat' => '1',
        ])->assertRedirect('/email/verify');

        $user = User::where('email', 'sari@gmail.com')->firstOrFail();
        $this->assertSame('Toko Sari', $user->store->nama);
    }

    public function test_produk_toko_lain_tidak_bisa_dibuka(): void
    {
        [$ownerB, $storeB, $produkB] = $this->buatTokoB();

        // Owner A mencoba buka / edit produk Toko B -> 403.
        $this->actingAs($this->ownerA())->get('/produk/' . $produkB->id)->assertForbidden();
        $this->actingAs($this->ownerA())->put('/produk/' . $produkB->id, [
            'nama' => 'Dicuri', 'kategori' => 'Sembako', 'harga' => 100, 'stok' => 1, 'aktif' => '1',
        ])->assertForbidden();
        $this->assertSame('Produk Rahasia Toko B', $produkB->fresh()->nama);

        // Owner B bisa buka produknya sendiri.
        $this->actingAs($ownerB)->get('/produk/' . $produkB->id)->assertOk();
    }

    public function test_daftar_produk_hanya_menampilkan_produk_toko_sendiri(): void
    {
        [$ownerB, $storeB, $produkB] = $this->buatTokoB();

        $this->actingAs($this->ownerA())->get('/produk')
            ->assertOk()
            ->assertSee('Beras Premium 5 kg')
            ->assertDontSee('Produk Rahasia Toko B');

        $this->actingAs($ownerB)->get('/produk')
            ->assertOk()
            ->assertSee('Produk Rahasia Toko B')
            ->assertDontSee('Beras Premium 5 kg');
    }

    public function test_transaksi_produk_toko_lain_ditolak(): void
    {
        [$ownerB, $storeB, $produkB] = $this->buatTokoB();

        $this->actingAs($this->ownerA())->post('/transaksi', [
            'product_id' => $produkB->id,
            'jumlah' => 1,
            'channel' => 'offline',
            'sold_at' => now()->format('Y-m-d\\TH:i'),
        ])->assertForbidden();

        $this->assertSame(0, Sale::where('product_id', $produkB->id)->count());
        $this->assertSame(10, $produkB->fresh()->stok);
    }

    public function test_produk_baru_otomatis_milik_toko_sendiri(): void
    {
        [$ownerB, $storeB, $produkB] = $this->buatTokoB();

        $this->actingAs($ownerB)->post('/produk', [
            'nama' => 'Gula Baru Toko B',
            'kategori' => 'Sembako',
            'harga' => 15000,
            'stok' => 5,
        ])->assertRedirect();

        $baru = Product::where('nama', 'Gula Baru Toko B')->firstOrFail();
        $this->assertSame($storeB->id, $baru->store_id);
    }

    public function test_insight_hanya_menghitung_toko_sendiri(): void
    {
        [$ownerB, $storeB, $produkB] = $this->buatTokoB();

        // Toko B jual 2 pcs hari ini — omzetnya hanya muncul di ringkasan B.
        Sale::create([
            'product_id' => $produkB->id,
            'user_id' => $ownerB->id,
            'sold_at' => now(),
            'jumlah' => 2,
            'harga_saat_jual' => 10000,
            'channel' => 'offline',
        ]);

        $storeA = $this->ownerA()->store;
        $ringkasanA = InsightService::ringkasan(30, $storeA->id);
        $ringkasanB = InsightService::ringkasan(30, $storeB->id);
        $ringkasanSemua = InsightService::ringkasan(30, null);

        $this->assertSame(20000, $ringkasanB['omzet_hari_ini']);
        $this->assertSame(1, $ringkasanB['total_transaksi']);
        // Transaksi B tidak ikut dihitung di A, tapi ikut di total tanpa filter.
        $this->assertSame($ringkasanA['total_transaksi'] + $ringkasanB['total_transaksi'], $ringkasanSemua['total_transaksi']);

        // Dashboard B tidak menampilkan produk terlaris A.
        $this->actingAs($ownerB)->get('/dashboard?periode=30')
            ->assertOk()
            ->assertDontSee('Beras Premium 5 kg');
    }
}
