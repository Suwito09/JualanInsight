<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_melihat_landing_publik(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Coba 14 Hari Gratis')
            ->assertSee('Rp49.000')
            ->assertSee('Dashboard penjualan')
            ->assertSee('Insight otomatis')
            ->assertSee('Impor dari CSV')
            ->assertDontSee('Lihat Demo');
    }

    public function test_landing_menampilkan_logo_dan_favicon(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('img/logo-jualaninsight.png', false)
            ->assertSee('rel="icon"', false);
        $this->assertFileExists(public_path('img/logo-jualaninsight.png'));
    }

    public function test_pengguna_login_dialihkan_dari_landing_ke_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::where('email', 'owner@demo.local')->firstOrFail();

        $this->actingAs($user)->get('/')->assertRedirect(route('home'));
    }

    public function test_demo_login_satu_klik(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post('/demo-login')->assertRedirect(route('home'));
        $this->assertAuthenticatedAs(User::where('email', 'owner@demo.local')->firstOrFail());
        $this->get('/dashboard')->assertOk()->assertSee('Dashboard');
    }

    public function test_demo_login_tanpa_seed_ditolak_dengan_jelas(): void
    {
        $this->post('/demo-login')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
