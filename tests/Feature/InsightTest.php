<?php

namespace Tests\Feature;

use App\Services\InsightService;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InsightTest extends TestCase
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

    private function jenis(array $insights): array
    {
        return array_column($insights, 'jenis');
    }

    public function test_insight_produk_lambat_mendeteksi_susu_dan_tepung(): void
    {
        $insights = InsightService::semua(30);
        $lambat = array_filter($insights, fn ($i) => $i['jenis'] === 'produk_lambat');
        $judul = implode(' ', array_column($lambat, 'judul'));

        $this->assertNotEmpty($lambat, 'Seharusnya ada insight produk lambat.');
        $this->assertStringContainsString('Susu UHT 1 L', $judul);
        $this->assertStringContainsString('Tepung Terigu 1 kg', $judul);
    }

    public function test_insight_restock_muncul_untuk_beras_yang_stoknya_menipis(): void
    {
        $insights = InsightService::semua(30);
        $restock = array_filter($insights, fn ($i) => $i['jenis'] === 'restock');
        $judul = implode(' ', array_column($restock, 'judul'));

        $this->assertNotEmpty($restock, 'Seharusnya ada rekomendasi restock.');
        $this->assertStringContainsString('Beras Premium 5 kg', $judul);
    }

    public function test_insight_anomali_mendeteksi_hari_lonjakan(): void
    {
        $insights = InsightService::semua(90);
        $anomali = array_filter($insights, fn ($i) => $i['jenis'] === 'anomali');

        $this->assertNotEmpty($anomali, 'Hari lonjakan 40 hari lalu seharusnya terdeteksi sebagai anomali.');
        $detail = implode(' ', array_column($anomali, 'detail'));
        // Jangan hardcode angka: omzet hari lonjakan ikut berubah menurut
        // hari dalam seminggu saat seed dijalankan (pernah 1.564.500 pada
        // 29 Nov, 1.545.000 pada 30 Nov). Hitung dari database.
        $omzetLonjakan = (int) \App\Models\Sale::whereDate('sold_at', now()->subDays(40)->toDateString())
            ->sum(\Illuminate\Support\Facades\DB::raw('jumlah * harga_saat_jual'));
        $this->assertStringContainsString(number_format($omzetLonjakan, 0, ',', '.'), $detail);
    }

    public function test_insight_pertumbuhan_dan_tersibuk_muncul_pada_periode_30_hari(): void
    {
        $insights = InsightService::semua(30);
        $jenis = $this->jenis($insights);

        $this->assertContains('pertumbuhan', $jenis);
        $this->assertContains('tersibuk', $jenis);
    }

    public function test_kelima_jenis_insight_ada_pada_periode_30_hari(): void
    {
        $jenis = $this->jenis(InsightService::semua(30));

        foreach (['pertumbuhan', 'produk_lambat', 'tersibuk', 'anomali', 'restock'] as $wajib) {
            $this->assertContains($wajib, $jenis, "Insight jenis {$wajib} seharusnya muncul.");
        }
    }

    public function test_halaman_insight_bisa_dibuka_owner(): void
    {
        $this->actingAs($this->owner())->get('/insight')->assertOk()->assertSee('Insight Otomatis dari Data');
    }

    /**
     * Regresi 30 Nov 2026: strftime() hanya ada di SQLite — dashboard
     * live (MySQL) 500. Ekspresi MySQL harus pakai DAYOFWEEK/HOUR.
     */
    public function test_ekspresi_hari_dan_jam_mysql_tanpa_strftime(): void
    {
        $this->assertSame('DAYOFWEEK(sold_at) - 1', InsightService::ekspresiHari('mysql'));
        $this->assertSame('HOUR(sold_at)', InsightService::ekspresiJam('mysql'));
        $this->assertStringNotContainsString('strftime', InsightService::ekspresiHari('mysql'));
        $this->assertStringNotContainsString('strftime', InsightService::ekspresiJam('mysql'));
    }

    public function test_ekspresi_hari_dan_jam_sqlite_tetap_strftime(): void
    {
        $this->assertStringContainsString("strftime('%w'", InsightService::ekspresiHari('sqlite'));
        $this->assertStringContainsString("strftime('%H'", InsightService::ekspresiJam('sqlite'));
    }
}
