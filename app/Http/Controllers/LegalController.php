<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/** Halaman legal publik (tidak butuh login). */
class LegalController extends Controller
{
    public function syaratKetentuan(): View
    {
        return view('legal.syarat-ketentuan');
    }
}
