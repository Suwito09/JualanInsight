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
}
