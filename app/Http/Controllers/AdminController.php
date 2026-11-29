<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'totalUser' => User::count(),
            'totalProduk' => Product::count(),
            'totalTransaksi' => Sale::count(),
            'logTerbaru' => AuditLog::with('user')->latest()->limit(20)->get(),
        ]);
    }

    public function auditLogs()
    {
        return view('admin.audit', [
            'logs' => AuditLog::with('user')->latest()->paginate(30),
        ]);
    }
}
