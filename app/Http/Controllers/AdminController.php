<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Store;
use App\Models\User;
use App\Services\MetrikBisnis;
use Illuminate\Http\Request;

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
}
