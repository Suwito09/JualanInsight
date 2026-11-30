<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Store;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /** Host domain admin (bila ADMIN_DOMAIN diisi di .env). */
    protected function domainAdmin(): ?string
    {
        $domain = config('app.admin_domain');
        return $domain ? strtolower(trim($domain)) : null;
    }

    protected function diDomainAdmin(Request $request): bool
    {
        $domain = $this->domainAdmin();
        return $domain !== null && strtolower($request->getHost()) === $domain;
    }

    /** Keluar dan batalkan sesi (dipakai saat akun salah domain). */
    protected function keluar(Request $request): void
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function showLogin(Request $request)
    {
        $untukAdmin = $this->diDomainAdmin($request) || $request->query('untuk') === 'admin';

        return view('auth.login', ['untukAdmin' => $untukAdmin]);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (! Auth::attempt($data, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        $user = Auth::user();

        // Pemisahan domain login (bila ADMIN_DOMAIN diisi).
        if ($this->diDomainAdmin($request)) {
            // Domain admin: hanya akun admin yang boleh masuk.
            if (! $user->isAdmin()) {
                $this->keluar($request);
                AuditLog::record($user, 'login_ditolak', 'Owner mencoba login lewat domain admin.');
                return back()->withErrors(['email' => 'Domain ini khusus admin. Login pemilik toko lewat domain utama.'])->onlyInput('email');
            }
            AuditLog::record($user, 'login', 'Admin login lewat domain admin.');
            return redirect()->route('admin.dashboard');
        }
        if ($this->domainAdmin() !== null && $user->isAdmin()) {
            // Admin nyasar ke domain utama: arahkan ke domain admin.
            $this->keluar($request);
            return redirect()->away('https://'.$this->domainAdmin().'/login?untuk=admin');
        }

        AuditLog::record($user, 'login', 'Pengguna login.');
        return redirect()->intended('/');
    }

    public function showRegister(Request $request)
    {
        // Domain admin khusus login; pendaftaran owner lewat domain utama.
        if ($this->diDomainAdmin($request)) {
            return redirect()->route('login');
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        // Registrasi publik hanya owner; admin hanya dari seeder.
        // Domain admin tidak menerima pendaftaran.
        if ($this->diDomainAdmin($request)) {
            return redirect()->route('login');
        }
        // Hari 1-2 SaaS: daftar langsung membuat 1 toko trial 14 hari.
        $data = $request->validate([
            'name' => 'required|string|max:100',
            // Aturan bos (30 Nov 2026): pendaftaran hanya menerima Gmail.
            'email' => ['required', 'email', 'max:150', 'unique:users,email', 'regex:/@gmail\.com$/i'],
            'password' => 'required|string|min:8|confirmed',
            'nama_toko' => 'nullable|string|max:120',
            'telepon' => 'nullable|string|max:20',
            // Syarat & Ketentuan v1.0 (1 Des 2026): wajib dicentang.
            'setuju_syarat' => 'accepted',
        ], [
            'email.regex' => 'Pendaftaran hanya menerima alamat Gmail (@gmail.com).',
            'setuju_syarat.accepted' => 'Anda harus membaca dan menyetujui Syarat & Ketentuan untuk mendaftar.',
        ]);

        [$user, $store] = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => Hash::make($data['password']),
                'role' => 'owner',
                'terms_accepted_at' => now(),
            ]);

            $store = Store::create([
                'nama' => $data['nama_toko'] ?? "Toko {$data['name']}",
                'telepon' => $data['telepon'] ?? null,
                'owner_id' => $user->id,
                'status' => Store::STATUS_TRIAL,
                'plan' => Store::PLAN_TRIAL,
                'trial_ends_at' => now()->addDays(14),
            ]);
            $user->update(['store_id' => $store->id]);

            // Hari 3 SaaS: toko baru langsung dapat 5 produk contoh.
            Store::seedContohProduk($store);

            return [$user, $store];
        });

        event(new Registered($user));
        Auth::login($user);
        AuditLog::record($user, 'registrasi', "Akun owner baru: {$user->email}. Toko dibuat: {$store->nama} (trial 14 hari). Menyetujui Syarat & Ketentuan v1.0.");
        return redirect()->route('verification.notice');
    }

    /** Hari 6-7 SaaS: masuk demo satu klik dari landing (akun demo publik). */
    public function demoLogin(Request $request)
    {
        // Akun demo adalah owner; tidak berlaku di domain admin.
        if ($this->diDomainAdmin($request)) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun demo hanya untuk pemilik toko, lewat domain utama.',
            ]);
        }

        $demo = User::where('email', 'owner@demo.local')->first();
        if (! $demo) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun demo belum tersedia (database belum di-seed).',
            ]);
        }

        Auth::login($demo);
        $request->session()->regenerate();
        AuditLog::record($demo, 'login', 'Masuk lewat akun demo dari landing.');

        return redirect()->route('home');
    }

    public function logout(Request $request)
    {
        AuditLog::record(Auth::user(), 'logout', 'Pengguna logout.');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

    public function showVerifyNotice()
    {
        return view('auth.verify');
    }

    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();
        event(new Verified($request->user()));
        return redirect('/')->with('sukses', 'Email terverifikasi. Selamat datang di JualanInsight!');
    }

    public function resendVerification(Request $request)
    {
        $request->user()->sendEmailVerificationNotification();
        return back()->with('sukses', 'Link verifikasi dikirim ulang. Periksa kotak masuk emailmu.');
    }
}
