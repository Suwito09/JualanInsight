<?php

namespace Tests\Feature;

use App\Mail\LanggananReminderMail;
use App\Models\Product;
use App\Models\Store;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PengingatPembekuanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
    }

    private function owner(): User
    {
        return User::where('email', 'owner@demo.local')->firstOrFail();
    }

    private function aturTrial(int $hariDariSekarang): Store
    {
        $store = $this->owner()->store;
        $store->update([
            'plan' => Store::PLAN_TRIAL,
            'status' => Store::STATUS_TRIAL,
            'trial_ends_at' => today()->addDays($hariDariSekarang),
        ]);

        return $store->fresh();
    }

    public function test_h3_kirim_email_dan_tetap_trial(): void
    {
        $this->aturTrial(3);
        $this->artisan('app:periksa-langganan')->assertSuccessful();

        Mail::assertSent(LanggananReminderMail::class, function ($mail) {
            return $mail->jenis === 'h3' && str_contains($mail->envelope()->subject, '3 hari lagi');
        });
        $this->assertSame(Store::STATUS_TRIAL, $this->owner()->store->fresh()->status);
    }

    public function test_h1_kirim_email(): void
    {
        $this->aturTrial(1);
        $this->artisan('app:periksa-langganan')->assertSuccessful();

        Mail::assertSent(LanggananReminderMail::class, fn ($mail) => $mail->jenis === 'h1');
    }

    public function test_habis_kirim_email_tanpa_langsung_beku(): void
    {
        $this->aturTrial(0);
        $this->artisan('app:periksa-langganan')->assertSuccessful();

        Mail::assertSent(LanggananReminderMail::class, fn ($mail) => $mail->jenis === 'habis');
        $this->assertSame(Store::STATUS_TRIAL, $this->owner()->store->fresh()->status);
    }

    public function test_telat_1_hari_jadi_telat_belum_beku(): void
    {
        $this->aturTrial(-1);
        $this->artisan('app:periksa-langganan')->assertSuccessful();

        $this->assertSame(Store::STATUS_TELAT, $this->owner()->store->fresh()->status);
        Mail::assertNotSent(LanggananReminderMail::class);
    }

    public function test_telat_2_hari_belum_beku(): void
    {
        $this->aturTrial(-2);
        $this->artisan('app:periksa-langganan')->assertSuccessful();

        $this->assertSame(Store::STATUS_TELAT, $this->owner()->store->fresh()->status);
    }

    public function test_telat_3_hari_dibekukan_dan_email(): void
    {
        $this->aturTrial(-3);
        $this->artisan('app:periksa-langganan')->assertSuccessful();

        $this->assertSame(Store::STATUS_DIBEKUKAN, $this->owner()->store->fresh()->status);
        Mail::assertSent(LanggananReminderMail::class, fn ($mail) => $mail->jenis === 'dibekukan');
    }

    public function test_perintah_dua_kali_hanya_kirim_satu_email(): void
    {
        $this->aturTrial(3);
        $this->artisan('app:periksa-langganan')->assertSuccessful();
        $this->artisan('app:periksa-langganan')->assertSuccessful();

        Mail::assertSentTimes(LanggananReminderMail::class, 1);
    }

    public function test_toko_jauh_dari_habis_tidak_dikirim(): void
    {
        $this->aturTrial(10);
        $this->artisan('app:periksa-langganan')->assertSuccessful();

        Mail::assertNotSent(LanggananReminderMail::class);
        $this->assertSame(Store::STATUS_TRIAL, $this->owner()->store->fresh()->status);
    }

    public function test_pro_habis_3_hari_juga_dibekukan(): void
    {
        $owner = $this->owner();
        $owner->store->update(['plan' => Store::PLAN_PRO, 'status' => Store::STATUS_AKTIF]);
        Subscription::create([
            'store_id' => $owner->store_id,
            'order_id' => 'JI-uji-telat',
            'plan' => Store::PLAN_PRO,
            'status' => Subscription::STATUS_LUNAS,
            'gross_amount' => 49000,
            'paid_until' => today()->subDays(3),
        ]);

        $this->artisan('app:periksa-langganan')->assertSuccessful();
        $this->assertSame(Store::STATUS_DIBEKUKAN, $owner->store->fresh()->status);
    }

    public function test_pro_masih_aktif_tidak_disentuh(): void
    {
        $owner = $this->owner();
        $owner->store->update(['plan' => Store::PLAN_PRO, 'status' => Store::STATUS_AKTIF]);
        Subscription::create([
            'store_id' => $owner->store_id,
            'order_id' => 'JI-uji-aktif',
            'plan' => Store::PLAN_PRO,
            'status' => Subscription::STATUS_LUNAS,
            'gross_amount' => 49000,
            'paid_until' => today()->addDays(20),
        ]);

        $this->artisan('app:periksa-langganan')->assertSuccessful();
        $this->assertSame(Store::STATUS_AKTIF, $owner->store->fresh()->status);
        Mail::assertNotSent(LanggananReminderMail::class);
    }

    public function test_toko_dibekukan_tidak_bisa_tambah_transaksi_tapi_data_masih_ada(): void
    {
        $owner = $this->owner();
        $owner->store->update(['status' => Store::STATUS_DIBEKUKAN]);
        $beras = Product::where('store_id', $owner->store_id)->where('nama', 'Beras Premium 5 kg')->firstOrFail();
        $stokAwal = $beras->stok;
        $jualAwal = $beras->sales()->count();

        $this->actingAs($owner)->post('/transaksi', [
            'product_id' => $beras->id,
            'jumlah' => 1,
            'channel' => 'offline',
            'sold_at' => now()->toDateTimeString(),
        ])->assertSessionHasErrors('toko');

        $this->assertSame($stokAwal, $beras->fresh()->stok);
        $this->assertSame($jualAwal, $beras->sales()->count());

        // Masih bisa login, lihat dashboard & produk.
        $this->actingAs($owner)->get('/dashboard')->assertOk()->assertSee('Akun dibekukan');
        $this->actingAs($owner)->get('/produk')->assertOk()->assertSee('Beras Premium 5 kg');
        $this->actingAs($owner)->get('/transaksi')->assertOk();
    }

    public function test_banner_h3_dan_h1_di_dashboard(): void
    {
        $this->aturTrial(3);
        $this->actingAs($this->owner())->get('/dashboard')
            ->assertOk()
            ->assertSee('Trial berakhir 3 hari lagi');

        $this->aturTrial(1);
        $this->actingAs($this->owner())->get('/dashboard')
            ->assertOk()
            ->assertSee('Trial berakhir besok');
    }
}
