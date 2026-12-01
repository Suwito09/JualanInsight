<?php

namespace Tests\Feature;

use App\Mail\TokoDiblokirMail;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Store;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Moderasi toko oleh admin (1 Des 2026): blokir/buka blokir, reset kata
 * sandi pemilik, dan hapus toko. Admin boleh; owner & tamu tidak.
 */
class AdminModerasiTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function buatToko(string $nama, array $atribut = []): Store
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $store = Store::create(array_merge([
            'nama' => $nama,
            'owner_id' => $owner->id,
        ], $atribut));
        $owner->update(['store_id' => $store->id]);

        return $store->fresh();
    }

    private function buatProduk(Store $store): Product
    {
        return Product::create([
            'store_id' => $store->id,
            'nama' => 'Beras Premium 5 kg',
            'kategori' => 'Sembako',
            'harga' => 62500,
            'stok' => 10,
        ]);
    }

    public function test_tamu_dan_owner_tidak_bisa_buka_halaman_kelola_toko(): void
    {
        $store = $this->buatToko('Warung Tutup');

        $this->get('/admin/toko')->assertRedirect('/login');

        $owner = $store->owner;
        $this->actingAs($owner)->get('/admin/toko')->assertForbidden();
        $this->actingAs($owner)->post(route('admin.toko.blokir', $store), ['alasan' => 'x'])->assertForbidden();
        $this->actingAs($owner)->post(route('admin.toko.resetKataSandi', $store))->assertForbidden();
        $this->actingAs($owner)->delete(route('admin.toko.hapus', $store))->assertForbidden();
    }

    public function test_admin_melihat_daftar_toko(): void
    {
        $admin = $this->buatAdmin();
        $this->buatToko('Warung Moderasi');

        $this->actingAs($admin)->get('/admin/toko')
            ->assertOk()
            ->assertSee('Warung Moderasi')
            ->assertSee('Blokir')
            ->assertSee('Reset kata sandi')
            ->assertSee('Hapus');
    }

    public function test_admin_memblokir_toko_dan_pemilik_tidak_bisa_jualan(): void
    {
        Mail::fake();
        $admin = $this->buatAdmin();
        $store = $this->buatToko('Warung Nakal');
        $produk = $this->buatProduk($store);
        $owner = $store->owner;

        $this->actingAs($admin)
            ->post(route('admin.toko.blokir', $store), ['alasan' => 'Menjual produk ilegal'])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $store = $store->fresh();
        $this->assertSame(Store::STATUS_DIBLOKIR, $store->status);
        $this->assertSame('Menjual produk ilegal', $store->alasan_blokir);
        $this->assertSame(Store::STATUS_TRIAL, $store->status_sebelum_blokir);
        Mail::assertSent(TokoDiblokirMail::class, fn ($m) => $m->store->id === $store->id);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'blokir_toko', 'store_id' => $store->id]);

        // Pemilik tidak bisa catat transaksi manual, Kasir, atau tambah produk.
        $this->actingAs($owner)->post('/transaksi', [
            'product_id' => $produk->id,
            'jumlah' => 1,
            'channel' => 'offline',
            'sold_at' => now()->toDateTimeString(),
        ])->assertSessionHasErrors('toko');

        $this->actingAs($owner)->post('/kasir/bayar', [
            'items' => [['product_id' => $produk->id, 'jumlah' => 1]],
            'metode_bayar' => 'tunai',
            'tunai_diterima' => 100000,
        ])->assertSessionHasErrors('toko');

        $this->actingAs($owner)->post('/produk', [
            'nama' => 'Produk Baru',
            'kategori' => 'Sembako',
            'harga' => 5000,
            'stok' => 5,
        ])->assertForbidden();

        // Banner blokir muncul di dashboard pemilik.
        $this->actingAs($owner)->get('/dashboard')
            ->assertOk()
            ->assertSee('Akun diblokir oleh admin')
            ->assertSee('Menjual produk ilegal');
    }

    public function test_blokir_tanpa_alasan_ditolak(): void
    {
        $admin = $this->buatAdmin();
        $store = $this->buatToko('Warung Alasan');

        $this->actingAs($admin)
            ->post(route('admin.toko.blokir', $store), ['alasan' => ''])
            ->assertSessionHasErrors('alasan');

        $this->assertSame(Store::STATUS_TRIAL, $store->fresh()->status);
    }

    public function test_admin_membuka_blokir_mengembalikan_status_semula(): void
    {
        $admin = $this->buatAdmin();
        $store = $this->buatToko('Warung Tobat');
        $store->update([
            'status_sebelum_blokir' => Store::STATUS_AKTIF,
            'status' => Store::STATUS_DIBLOKIR,
            'alasan_blokir' => 'Dulu nakal',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.toko.bukaBlokir', $store))
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $store = $store->fresh();
        $this->assertSame(Store::STATUS_AKTIF, $store->status);
        $this->assertNull($store->alasan_blokir);
        $this->assertNull($store->status_sebelum_blokir);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'buka_blokir_toko', 'store_id' => $store->id]);
    }

    public function test_periksa_langganan_tidak_mengubah_toko_diblokir(): void
    {
        $store = $this->buatToko('Warung Telat', ['trial_ends_at' => today()->subDays(5)]);
        $store->update([
            'status_sebelum_blokir' => Store::STATUS_TRIAL,
            'status' => Store::STATUS_DIBLOKIR,
            'alasan_blokir' => 'Pelanggaran',
        ]);

        $this->artisan('app:periksa-langganan')->assertExitCode(0);

        $this->assertSame(Store::STATUS_DIBLOKIR, $store->fresh()->status);
    }

    public function test_admin_reset_kata_sandi_pemilik_mengirim_tautan(): void
    {
        Notification::fake();
        $admin = $this->buatAdmin();
        $store = $this->buatToko('Warung Lupa');
        $owner = $store->owner;

        $this->actingAs($admin)
            ->post(route('admin.toko.resetKataSandi', $store))
            ->assertRedirect()
            ->assertSessionHas('sukses');

        Notification::assertSentTo($owner, ResetPassword::class);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'reset_kata_sandi_pemilik', 'store_id' => $store->id]);
    }

    public function test_admin_menghapus_toko_beserta_akun_pemiliknya(): void
    {
        $admin = $this->buatAdmin();
        $store = $this->buatToko('Warung Hapus');
        $produk = $this->buatProduk($store);
        Sale::create([
            'product_id' => $produk->id,
            'user_id' => $store->owner_id,
            'sold_at' => now(),
            'jumlah' => 1,
            'harga_saat_jual' => 62500,
            'channel' => 'offline',
        ]);
        Subscription::create([
            'store_id' => $store->id,
            'order_id' => 'JI-uji-hapus',
            'plan' => 'pro',
            'status' => 'lunas',
            'gross_amount' => 49000,
        ]);
        $owner = $store->owner;
        $ownerId = $owner->id;
        $ownerEmail = $owner->email;

        // Jejak audit si pemilik sebelum dihapus + token reset yang masih aktif.
        AuditLog::record($owner, 'login', 'Pemilik login sebelum toko dihapus.');
        DB::table('password_reset_tokens')->insert([
            'email' => $ownerEmail,
            'token' => Hash::make('token-rahasia'),
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.toko.hapus', $store))
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertDatabaseMissing('stores', ['id' => $store->id]);
        $this->assertDatabaseMissing('products', ['id' => $produk->id]);
        $this->assertDatabaseMissing('sales', ['product_id' => $produk->id]);
        $this->assertDatabaseMissing('subscriptions', ['store_id' => $store->id]);
        $this->assertDatabaseMissing('users', ['id' => $ownerId]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $ownerEmail]);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'hapus_toko']);
        $detail = AuditLog::where('aksi', 'hapus_toko')->firstOrFail()->detail;
        $this->assertStringContainsString('Warung Hapus', $detail);
        $this->assertStringContainsString($ownerEmail, $detail);
        // Jejak audit si pemilik tetap tersimpan, hanya tanpa user_id.
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'login', 'user_id' => null]);
    }

    public function test_admin_tidak_bisa_menghapus_toko_milik_admin(): void
    {
        $admin = $this->buatAdmin();
        $pemilikAdmin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $store = Store::create(['nama' => 'Toko Admin', 'owner_id' => $pemilikAdmin->id]);
        $pemilikAdmin->update(['store_id' => $store->id]);

        $this->actingAs($admin)
            ->delete(route('admin.toko.hapus', $store))
            ->assertSessionHasErrors('hapus');

        $this->assertDatabaseHas('stores', ['id' => $store->id]);
    }
}
