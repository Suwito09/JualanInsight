<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Halaman legal publik (tidak butuh login). */
class LegalController extends Controller
{
    /**
     * Syarat & Ketentuan v1.0 (1 Des 2026) disajikan sebagai dokumen PDF,
     * seperti perusahaan profesional — bukan halaman HTML.
     * Berkas: public/syarat-ketentuan.pdf (dibuat ulang dengan
     * ~/workspace/tools/buat_pdf_syarat.py setiap kali isi berubah).
     */
    public function syaratKetentuan(): BinaryFileResponse
    {
        return response()->file(
            public_path('syarat-ketentuan.pdf'),
            ['Content-Disposition' => 'inline; filename="Syarat-dan-Ketentuan-JualanInsight-v1.0.pdf"']
        );
    }
}
