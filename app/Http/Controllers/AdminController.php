<?php

namespace App\Http\Controllers;

use App\Mail\TokoDiblokirMail;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Store;
use App\Models\User;
use App\Services\MetrikBisnis;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'totalUser' => User::count(),
            'totalProduk' => Product::count(),
            'totalTransaksi' => Sale::count(),
            'logTerbaru' => AuditLog::with(['user', 'store'])->latest()->limit(20)->get(),
            // Hari 11 SaaS: metrik bisnis bos — semua dihitung dari data.
            'bisnis' => MetrikBisnis::ringkasan(),
        ]);
    }

    /** Hari 4 SaaS: log audit bisa difilter per toko (?toko={id}). */
    public function auditLogs(Request $request)
    {
        $tokoId = $request->query('toko');
        $q = AuditLog::with(['user', 'store'])->latest();
        if ($tokoId) {
            $q->where('store_id', $tokoId);
        }

        return view('admin.audit', [
            'logs' => $q->paginate(30)->withQueryString(),
            'tokos' => Store::orderBy('nama')->get(),
            'tokoId' => $tokoId ? (int) $tokoId : null,
        ]);
    }

    /**
     * Moderasi toko (1 Des 2026): daftar semua toko beserta pemilik,
     * paket, status, dan jumlah produk/transaksi — dengan tombol Blokir,
     * Reset kata sandi pemilik, dan Hapus di tiap baris.
     */
    public function toko()
    {
        return view('admin.toko', [
            'tokos' => Store::with('owner')->withCount(['products', 'sales'])
                ->orderBy('status')->orderBy('nama')->paginate(30),
        ]);
    }

    /** Blokir toko karena pelanggaran: pemilik tetap bisa login & lihat data, tapi tidak bisa jualan atau ubah produk. */
    public function blokir(Request $request, Store $store)
    {
        $data = $request->validate(['alasan' => 'required|string|max:500']);
        if ($store->isDiblokir()) {
            return back()->withErrors(['blokir' => "Toko {$store->nama} sudah diblokir."]);
        }
        $store->update([
            'status_sebelum_blokir' => $store->status,
            'status' => Store::STATUS_DIBLOKIR,
            'alasan_blokir' => $data['alasan'],
        ]);
        if ($store->owner) {
            Mail::to($store->owner->email)->send(new TokoDiblokirMail($store));
        }
        AuditLog::record($request->user(), 'blokir_toko', "Toko {$store->nama} diblokir. Alasan: {$data['alasan']}.", $store->id);

        return back()->with('sukses', "Toko {$store->nama} diblokir.");
    }

    /** Buka blokir: kembalikan status toko seperti sebelum diblokir. */
    public function bukaBlokir(Request $request, Store $store)
    {
        if (! $store->isDiblokir()) {
            return back()->withErrors(['blokir' => "Toko {$store->nama} tidak sedang diblokir."]);
        }
        $store->update([
            'status' => $store->status_sebelum_blokir ?: Store::STATUS_AKTIF,
            'alasan_blokir' => null,
            'status_sebelum_blokir' => null,
        ]);
        AuditLog::record($request->user(), 'buka_blokir_toko', "Blokir toko {$store->nama} dibuka.", $store->id);

        return back()->with('sukses', "Blokir toko {$store->nama} dibuka.");
    }

    /**
     * Reset kata sandi pemilik: kirim tautan atur ulang ke email pemilik
     * lewat broker reset yang sama dengan "Lupa kata sandi?" — admin
     * tidak pernah memegang kata sandi siapa pun. Kata sandi lama tetap
     * berlaku sampai pemilik memakai tautan itu; yang langsung berhenti
     * adalah penjualan, lewat Blokir.
     */
    public function resetKataSandi(Request $request, Store $store)
    {
        $owner = $store->owner;
        if (! $owner) {
            return back()->withErrors(['reset' => "Toko {$store->nama} tidak punya pemilik."]);
        }
        Password::sendResetLink(['email' => $owner->email]);
        AuditLog::record($request->user(), 'reset_kata_sandi_pemilik', "Tautan atur ulang kata sandi dikirim ke {$owner->email} (pemilik {$store->nama}).", $store->id);

        return back()->with('sukses', "Tautan atur ulang kata sandi dikirim ke {$owner->email}.");
    }

    /**
     * Hapus toko permanen BESERTA akun pemiliknya: produk & penjualan ikut
     * terhapus (cascade), langganan ikut terhapus, akun pemilik dihapus
     * (akun admin tidak pernah dihapus dari sini). Token atur ulang kata
     * sandi si pemilik ikut dibersihkan. Jejak audit tetap tersimpan —
     * baris audit milik pemilik jadi tanpa user_id (nullOnDelete), jadi
     * riwayatnya tetap bisa dibaca tanpa nama pemilik.
     */
    public function hapusToko(Request $request, Store $store)
    {
        if ($store->owner && $store->owner->isAdmin()) {
            return back()->withErrors(['hapus' => 'Toko milik admin tidak bisa dihapus dari sini.']);
        }
        $nama = $store->nama;
        $id = $store->id;
        $owner = $store->owner;
        $emailPemilik = $owner?->email;
        $store->delete();
        if ($owner && ! $owner->isAdmin()) {
            $owner->delete();
        }
        if ($emailPemilik) {
            DB::table('password_reset_tokens')->where('email', $emailPemilik)->delete();
        }
        AuditLog::record($request->user(), 'hapus_toko', "Toko {$nama} (id {$id}) dihapus oleh admin beserta semua produk, transaksi, dan langganannya. Akun pemilik" . ($emailPemilik ? " ({$emailPemilik})" : '') . ' ikut dihapus.');

        return back()->with('sukses', "Toko {$nama} beserta akun pemiliknya dihapus.");
    }
}
