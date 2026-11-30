<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardBosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function buatToko(string $nama, array $atribut): Store
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $store = Store::create(array_merge([
            'nama' => $nama,
            'owner_id' => $owner->id,
        ], $atribut));
        $owner->update(['store_id' => $store->id]);

        return $store->fresh();
    }

    public function test_admin_melihat_metrik_bisnis_dihitung_dari_data(): void
    {
        // Trial yang habis 2 hari lagi → mau churn.
        $this->buatToko('Warung Churn', [
            'plan' => Store::PLAN_TRIAL,
            'status' => Store::STATUS_TRIAL,
            'trial_ends_at' => today()->addDays(2),
        ]);

        // Pro aktif (bayar bulan ini) → penyumbang MRR.
        $pro = $this->buatToko('Warung Pro', [
            'plan' => Store::PLAN_PRO,
            'status' => Store::STATUS_AKTIF,
        ]);
        Subscription::create([
            'store_id' => $pro->id,
            'order_id' => 'JI-uji-pro-aktif',
            'plan' => Store::PLAN_PRO,
            'status' => Subscription::STATUS_LUNAS,
            'gross_amount' => 49000,
            'paid_until' => today()->addDays(20),
        ]);

        // Pro telat 1 hari (bayar bulan lalu) → mau churn, bukan MRR.
        $telat = $this->buatToko('Warung Telat', [
            'plan' => Store::PLAN_PRO,
            'status' => Store::STATUS_TELAT,
        ]);
        $sub = Subscription::create([
            'store_id' => $telat->id,
            'order_id' => 'JI-uji-pro-telat',
            'plan' => Store::PLAN_PRO,
            'status' => Subscription::STATUS_LUNAS,
            'gross_amount' => 49000,
            'paid_until' => today()->subDay(),
        ]);
        $sub->update(['created_at' => now()->subMonth()]);

        // Trial dibekukan → tidak masuk daftar churn.
        $this->buatToko('Warung Beku', [
            'plan' => Store::PLAN_TRIAL,
            'status' => Store::STATUS_DIBEKUKAN,
            'trial_ends_at' => today()->subDays(5),
        ]);

        $admin = User::where('email', 'admin@demo.local')->firstOrFail();
        $res = $this->actingAs($admin)->get('/admin')->assertOk();

        // MRR = 1 toko Pro aktif × Rp49.000 (bukan angka ketik manual).
        $res->assertSee('MRR')->assertSee('Rp49.000');
        // Jumlah per status: trial 2 (demo + Warung Churn), aktif 1, telat 1, dibekukan 1.
        $res->assertSee('Total toko')->assertSee('4');
        // Langganan baru & pendapatan bulan ini hanya dari Warung Pro.
        $res->assertSee('Langganan baru bulan ini');
        // Total pendapatan = 2 × Rp49.000.
        $res->assertSee('Rp98.000');

        // Daftar churn berisi Warung Churn & Warung Telat, bukan Warung Beku/demo.
        // (Warung Beku memang tampil di tabel "Semua toko" di bawah — yang dicek
        // di sini hanya bagian churn.)
        $html = $res->getContent();
        $churn = substr($html, strpos($html, 'Toko yang mau churn'), strpos($html, 'Semua toko') - strpos($html, 'Toko yang mau churn'));
        $this->assertStringContainsString('Warung Churn', $churn);
        $this->assertStringContainsString('Warung Telat', $churn);
        $this->assertStringNotContainsString('Warung Beku', $churn);
    }

    public function test_bukan_admin_tidak_bisa_buka_dashboard_bos(): void
    {
        $owner = User::where('email', 'owner@demo.local')->firstOrFail();
        $this->actingAs($owner)->get('/admin')->assertForbidden();
    }

    public function test_mrr_nol_bila_tidak_ada_pro_aktif(): void
    {
        $admin = User::where('email', 'admin@demo.local')->firstOrFail();
        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('Rp0');
    }
}
