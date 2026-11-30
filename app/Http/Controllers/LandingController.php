<?php

namespace App\Http\Controllers;

use App\Models\Store;

/** Hari 6-7 SaaS: halaman depan publik. Pengguna login dialihkan ke dashboard. */
class LandingController extends Controller
{
    public function show()
    {
        // Domain admin tidak menampilkan landing: tamu ke login,
        // admin ke dashboard admin, owner kembali ke domain utama.
        if (config('app.admin_domain') && strtolower(request()->getHost()) === strtolower(config('app.admin_domain'))) {
            if (auth()->check()) {
                return auth()->user()->isAdmin()
                    ? redirect()->route('admin.dashboard')
                    : redirect()->away(config('app.url'));
            }
            return redirect()->route('login');
        }

        if (auth()->check()) {
            return redirect()->route('home');
        }

        // Tiga produk contoh pertama: data yang sama dengan yang dibuat saat
        // toko baru daftar (Store::CONTOH_PRODUK), jadi hero selalu jujur.
        return view('landing', ['contoh' => array_slice(Store::CONTOH_PRODUK, 0, 3)]);
    }
}
