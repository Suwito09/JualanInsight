<?php

namespace App\Http\Controllers;

use App\Models\Store;

/** Hari 6-7 SaaS: halaman depan publik. Pengguna login dialihkan ke dashboard. */
class LandingController extends Controller
{
    public function show()
    {
        if (auth()->check()) {
            return redirect()->route('home');
        }

        // Tiga produk contoh pertama: data yang sama dengan yang dibuat saat
        // toko baru daftar (Store::CONTOH_PRODUK), jadi hero selalu jujur.
        return view('landing', ['contoh' => array_slice(Store::CONTOH_PRODUK, 0, 3)]);
    }
}
