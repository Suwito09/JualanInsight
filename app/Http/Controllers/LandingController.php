<?php

namespace App\Http\Controllers;

/** Hari 6-7 SaaS: halaman depan publik. Pengguna login dialihkan ke dashboard. */
class LandingController extends Controller
{
    public function show()
    {
        if (auth()->check()) {
            return redirect()->route('home');
        }

        return view('landing');
    }
}
