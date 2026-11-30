<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pemisahan domain login: domain utama untuk owner, domain admin
 * (ADMIN_DOMAIN) khusus untuk admin. Bila ADMIN_DOMAIN kosong,
 * pemisahan tidak aktif dan semua login lewat satu domain.
 */
class DomainLoginTest extends TestCase
{
    use RefreshDatabase;

    private string $adminHost = 'admin.startup.test';

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('app.admin_domain', $this->adminHost);
        config()->set('app.url', 'https://startup.click-noir.web.id');
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'email' => 'bos@demo.local']);
    }

    private function owner(): User
    {
        return User::factory()->create(['role' => 'owner', 'email' => 'toko@demo.local']);
    }

    public function test_admin_login_lewat_domain_utama_diarahkan_ke_domain_admin(): void
    {
        $this->admin();
        $this->post('http://startup.click-noir.web.id/login', [
            'email' => 'bos@demo.local',
            'password' => 'password',
        ])->assertRedirect('https://'.$this->adminHost.'/login?untuk=admin');
        $this->assertGuest();
    }

    public function test_owner_login_lewat_domain_admin_ditolak(): void
    {
        $this->owner();
        $this->post('http://'.$this->adminHost.'/login', [
            'email' => 'toko@demo.local',
            'password' => 'password',
        ])->assertRedirect()->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_login_lewat_domain_admin_masuk_dashboard_admin(): void
    {
        $this->admin();
        $this->post('http://'.$this->adminHost.'/login', [
            'email' => 'bos@demo.local',
            'password' => 'password',
        ])->assertRedirect('http://'.$this->adminHost.'/admin');
        $this->assertAuthenticatedAs(User::where('email', 'bos@demo.local')->first());
    }

    public function test_owner_login_lewat_domain_utama_tetap_berfungsi(): void
    {
        $this->owner();
        $this->post('http://startup.click-noir.web.id/login', [
            'email' => 'toko@demo.local',
            'password' => 'password',
        ])->assertRedirect('/');
        $this->assertAuthenticatedAs(User::where('email', 'toko@demo.local')->first());
    }

    public function test_root_domain_admin_mengarahkan_tamu_ke_login(): void
    {
        $this->get('http://'.$this->adminHost.'/')->assertRedirect(route('login'));
    }

    public function test_register_di_domain_admin_diarahkan_ke_login(): void
    {
        $this->get('http://'.$this->adminHost.'/register')->assertRedirect(route('login'));
    }

    public function test_halaman_login_domain_admin_bertuliskan_masuk_admin(): void
    {
        $this->get('http://'.$this->adminHost.'/login')->assertOk()->assertSee('Masuk Admin');
    }
}
