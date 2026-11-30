<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LanggananTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config([
            'services.midtrans.server_key' => 'SB-Mid-test-server-key',
            'services.midtrans.client_key' => 'SB-Mid-test-client-key',
            'services.midtrans.is_production' => false,
        ]);
    }

    private function owner(): User
    {
        return User::where('email', 'owner@demo.local')->firstOrFail();
    }

    private function buatLangganan(Store $store): Subscription
    {
        return Subscription::create([
            'store_id' => $store->id,
            'order_id' => 'JI-' . $store->id . '-test-' . random_int(1000, 9999),
            'plan' => Store::PLAN_PRO,
            'status' => Subscription::STATUS_MENUNGGU,
            'gross_amount' => Store::HARGA_PRO_PER_BULAN,
        ]);
    }

    private function payload(Subscription $sub, string $status, array $tambahan = []): array
    {
        $data = array_merge([
            'order_id' => $sub->order_id,
            'status_code' => '200',
            'gross_amount' => '49000',
            'transaction_status' => $status,
            'payment_type' => 'qris',
        ], $tambahan);
        $data['signature_key'] = hash('sha512', $data['order_id'] . $data['status_code'] . $data['gross_amount'] . 'SB-Mid-test-server-key');

        return $data;
    }

    public function test_halaman_langganan_trial_menampilkan_upgrade(): void
    {
        $this->actingAs($this->owner())->get('/langganan')
            ->assertOk()
            ->assertSee('Trial')
            ->assertSee('Upgrade ke Pro');
    }

    public function test_bayar_tanpa_kunci_midtrans_ditolak_jelas(): void
    {
        config(['services.midtrans.server_key' => null, 'services.midtrans.client_key' => null]);

        $this->actingAs($this->owner())->post('/langganan/bayar')
            ->assertSessionHasErrors('midtrans');
        $this->assertSame(0, Subscription::count());
    }

    public function test_bayar_membuat_order_dan_menampilkan_snap(): void
    {
        Http::fake([
            'app.sandbox.midtrans.com/*' => Http::response([
                'token' => 'snap-token-abc',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v1/redirect/abc',
            ], 201),
        ]);

        $this->actingAs($this->owner())->post('/langganan/bayar')
            ->assertOk()
            ->assertSee('Bayar Sekarang')
            ->assertSee('snap-token-abc', false)
            ->assertSee('snap.pay', false);

        $sub = Subscription::firstOrFail();
        $this->assertSame(Subscription::STATUS_MENUNGGU, $sub->status);
        $this->assertSame(49000, $sub->gross_amount);
        $this->assertStringStartsWith('JI-', $sub->order_id);
    }

    public function test_webhook_settlement_mengaktifkan_pro(): void
    {
        $owner = $this->owner();
        $sub = $this->buatLangganan($owner->store);

        $this->postJson('/webhook/midtrans', $this->payload($sub, 'settlement'))
            ->assertOk()
            ->assertJson(['status' => 'lunas']);

        $store = $owner->store->fresh();
        $this->assertSame(Store::PLAN_PRO, $store->plan);
        $this->assertSame(Store::STATUS_AKTIF, $store->status);
        $this->assertTrue($store->bolehTambahProduk());
        $this->assertSame(now()->addDays(30)->toDateString(), $sub->fresh()->paid_until->toDateString());
    }

    public function test_webhook_idempotent_settlement_kedua_tidak_memperpanjang(): void
    {
        $owner = $this->owner();
        $sub = $this->buatLangganan($owner->store);

        $this->postJson('/webhook/midtrans', $this->payload($sub, 'settlement'))->assertOk();
        $pertama = $sub->fresh()->paid_until->toDateTimeString();

        $this->postJson('/webhook/midtrans', $this->payload($sub, 'settlement'))->assertOk();
        $this->assertSame($pertama, $sub->fresh()->paid_until->toDateTimeString());
    }

    public function test_webhook_signature_salah_ditolak(): void
    {
        $owner = $this->owner();
        $sub = $this->buatLangganan($owner->store);
        $data = $this->payload($sub, 'settlement');
        $data['signature_key'] = 'salah';

        $this->postJson('/webhook/midtrans', $data)->assertForbidden();
        $this->assertSame(Store::PLAN_TRIAL, $owner->store->fresh()->plan);
        $this->assertSame(Subscription::STATUS_MENUNGGU, $sub->fresh()->status);
    }

    public function test_webhook_pending_tetap_menunggu(): void
    {
        $owner = $this->owner();
        $sub = $this->buatLangganan($owner->store);

        $this->postJson('/webhook/midtrans', $this->payload($sub, 'pending'))->assertOk();
        $this->assertSame(Subscription::STATUS_MENUNGGU, $sub->fresh()->status);
        $this->assertSame(Store::PLAN_TRIAL, $owner->store->fresh()->plan);
    }

    public function test_webhook_capture_challenge_tidak_lunas(): void
    {
        $owner = $this->owner();
        $sub = $this->buatLangganan($owner->store);

        $this->postJson('/webhook/midtrans', $this->payload($sub, 'capture', ['fraud_status' => 'challenge']))->assertOk();
        $this->assertSame(Subscription::STATUS_MENUNGGU, $sub->fresh()->status);
        $this->assertSame(Store::PLAN_TRIAL, $owner->store->fresh()->plan);
    }

    public function test_webhook_order_tidak_dikenal_404(): void
    {
        $owner = $this->owner();
        $sub = $this->buatLangganan($owner->store);
        // Order diubah dulu, baru signature dihitung atas order yang baru.
        $sub->order_id = 'JI-tidak-ada';
        $data = $this->payload($sub, 'settlement');

        $this->postJson('/webhook/midtrans', $data)->assertNotFound();
    }

    public function test_tamu_tidak_bisa_buka_langganan(): void
    {
        $this->get('/langganan')->assertRedirect('/login');
        $this->post('/langganan/bayar')->assertRedirect('/login');
    }
}
