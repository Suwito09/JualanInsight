<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuditPerTokoTest extends TestCase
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

    /** Toko kedua (B) dengan 1 produk rahasia, seperti di StoreIsolationTest. */
    private function buatTokoB(): array
    {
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
            'harga' => 9999,
            'stok' => 5,
        ]);

        return [$ownerB, $storeB, $produkB];
    }

    public function test_audit_mencatat_store_id_pelaku(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->post('/produk', [
            'nama' => 'Produk Audit',
            'kategori' => 'Lainnya',
            'harga' => 5000,
            'stok' => 3,
        ])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'aksi' => 'tambah_produk',
            'store_id' => $owner->store_id,
        ]);

        $produk = Product::where('nama', 'Produk Audit')->firstOrFail();
        $this->actingAs($owner)->post('/transaksi', [
            'product_id' => $produk->id,
            'jumlah' => 1,
            'channel' => 'offline',
            'sold_at' => now()->toDateTimeString(),
        ])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'aksi' => 'tambah_transaksi',
            'store_id' => $owner->store_id,
        ]);
    }

    public function test_akses_toko_lain_ditolak_dan_dicatat_ke_toko_korban(): void
    {
        [$ownerB, $storeB, $produkB] = $this->buatTokoB();
        $produkA = Product::where('nama', 'Beras Premium 5 kg')->firstOrFail();
        $storeA = $this->owner()->store;

        $this->actingAs($ownerB)->get('/produk/' . $produkA->id)->assertForbidden();
        $this->assertDatabaseHas('audit_logs', [
            'aksi' => 'akses_ditolak',
            'store_id' => $storeA->id,
        ]);

        $this->actingAs($ownerB)->post('/transaksi', [
            'product_id' => $produkA->id,
            'jumlah' => 1,
            'channel' => 'offline',
            'sold_at' => now()->toDateTimeString(),
        ])->assertForbidden();
        $this->assertDatabaseHas('audit_logs', [
            'aksi' => 'akses_ditolak',
            'store_id' => $storeA->id,
        ]);
    }

    public function test_admin_bisa_melihat_tapi_tidak_bisa_menulis_ke_toko(): void
    {
        $produkA = Product::where('nama', 'Beras Premium 5 kg')->firstOrFail();
        $admin = $this->admin();

        // Baca boleh.
        $this->actingAs($admin)->get('/produk/' . $produkA->id)->assertOk();
        $this->actingAs($admin)->get('/produk')->assertOk();

        // Tulis ditolak.
        $this->actingAs($admin)->post('/produk', [
            'nama' => 'Produk Admin',
            'kategori' => 'Lainnya',
            'harga' => 5000,
            'stok' => 1,
        ])->assertForbidden();
        $this->actingAs($admin)->put('/produk/' . $produkA->id, [
            'nama' => 'Beras Diubah Admin',
            'kategori' => 'Sembako',
            'harga' => 63000,
            'stok' => 20,
            'aktif' => '1',
        ])->assertForbidden();
        $this->actingAs($admin)->post('/transaksi', [
            'product_id' => $produkA->id,
            'jumlah' => 1,
            'channel' => 'offline',
            'sold_at' => now()->toDateTimeString(),
        ])->assertForbidden();

        $this->assertSame('Beras Premium 5 kg', $produkA->fresh()->nama);
        $this->assertDatabaseMissing('products', ['nama' => 'Produk Admin']);
    }

    public function test_admin_audit_bisa_difilter_per_toko(): void
    {
        [$ownerB, $storeB, $produkB] = $this->buatTokoB();
        $ownerA = $this->owner();

        $this->actingAs($ownerA)->post('/produk', [
            'nama' => 'Produk Audit A',
            'kategori' => 'Lainnya',
            'harga' => 5000,
            'stok' => 1,
        ])->assertRedirect();
        $this->actingAs($ownerB)->post('/produk', [
            'nama' => 'Produk Audit B',
            'kategori' => 'Lainnya',
            'harga' => 6000,
            'stok' => 1,
        ])->assertRedirect();

        // Buang pesan sukses (flash) dari POST terakhir supaya tidak
        // terbaca sebagai isi halaman audit di bawah ini.
        $this->actingAs($this->admin())->get('/dashboard');

        $this->actingAs($this->admin())->get('/admin/audit?toko=' . $ownerA->store_id)
            ->assertOk()
            ->assertSee('Produk Audit A')
            ->assertDontSee('Produk Audit B');

        $this->actingAs($this->admin())->get('/admin/audit?toko=' . $storeB->id)
            ->assertOk()
            ->assertSee('Produk Audit B')
            ->assertDontSee('Produk Audit A');
    }
}
