<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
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

    public function test_admin_dashboard_dialihkan_ke_dashboard_bos(): void
    {
        $this->actingAs($this->admin())->get('/dashboard')
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_nav_admin_tidak_menampilkan_link_dashboard(): void
    {
        $this->actingAs($this->admin())->get('/admin')
            ->assertOk()
            ->assertDontSee('href="' . route('home') . '"', false);
    }

    public function test_nav_owner_tetap_menampilkan_link_dashboard(): void
    {
        $this->actingAs($this->owner())->get('/dashboard')
            ->assertOk()
            ->assertSee('href="' . route('home') . '"', false);
    }

    public function test_guest_tidak_bisa_akses_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/insight')->assertRedirect('/login');
        $this->get('/transaksi')->assertRedirect('/login');
    }

    public function test_dashboard_menampilkan_angka_ringkasan_yang_benar(): void
    {
        $response = $this->actingAs($this->owner())->get('/dashboard?periode=30');
        $response->assertOk();

        $omzet30 = (int) Sale::whereDate('sold_at', '>=', now()->subDays(29)->toDateString())
            ->sum(DB::raw('jumlah * harga_saat_jual'));
        $transaksi30 = Sale::whereDate('sold_at', '>=', now()->subDays(29)->toDateString())->count();

        // Angka yang tampil di halaman harus sama dengan hitungan langsung dari database.
        $response->assertSee('Rp' . number_format($omzet30, 0, ',', '.'));
        $this->assertStringContainsString((string) $transaksi30, $response->getContent());
    }

    public function test_filter_periode_mengubah_angka(): void
    {
        $tujuh = $this->actingAs($this->owner())->get('/dashboard?periode=7');
        $tujuh->assertOk();
        $sembilanPuluh = $this->actingAs($this->owner())->get('/dashboard?periode=90');
        $sembilanPuluh->assertOk();

        $omzet7 = (int) Sale::whereDate('sold_at', '>=', now()->subDays(6)->toDateString())
            ->sum(DB::raw('jumlah * harga_saat_jual'));
        $tujuh->assertSee('Rp' . number_format($omzet7, 0, ',', '.'));
    }

    public function test_produk_terlaris_tampil_di_dashboard(): void
    {
        $response = $this->actingAs($this->owner())->get('/dashboard?periode=30');
        $response->assertOk()->assertSee('Beras Premium 5 kg');
    }

    public function test_grafik_tren_menampilkan_batang_penjualan_hari_ini_dan_mulai_dari_kanan(): void
    {
        // Skenario bos: toko baru yang penjualannya hanya hari ini (2 transaksi
        // Rp768.500). Batang hari ini harus ada setinggi penuh (170px, karena
        // itu hari tertinggi) di ujung kanan, dan halaman harus menggeser
        // grafik ke kanan saat dibuka supaya batang itu langsung terlihat di HP.
        $pemilik = User::factory()->create(['role' => 'owner']);
        $toko = \App\Models\Store::create([
            'nama' => 'Warung Tes', 'owner_id' => $pemilik->id,
            'status' => \App\Models\Store::STATUS_TRIAL,
            'plan' => \App\Models\Store::PLAN_TRIAL,
            'trial_ends_at' => now()->addDays(14),
        ]);
        $pemilik->update(['store_id' => $toko->id]);
        $produk = \App\Models\Product::create([
            'store_id' => $toko->id, 'nama' => 'Minyak Goreng 2 L',
            'kategori' => 'Sembako', 'harga' => 384250, 'stok' => 20, 'aktif' => true,
        ]);
        \App\Models\Sale::create([
            'product_id' => $produk->id, 'user_id' => $pemilik->id,
            'sold_at' => now(), 'jumlah' => 2, 'harga_saat_jual' => 384250,
            'channel' => 'toko',
        ]);

        $response = $this->actingAs($pemilik)->get('/dashboard?periode=30');
        $response->assertOk();
        $html = $response->getContent();

        // Batang terakhir (hari ini, indeks 29): x=583, tinggi penuh 170.
        $this->assertStringContainsString('x="583"', $html);
        $this->assertStringContainsString('height="170"', $html);
        $this->assertStringContainsString('Geser grafik ke kiri', $html);
        $this->assertStringContainsString('wadah.scrollLeft = wadah.scrollWidth', $html);
    }
}
