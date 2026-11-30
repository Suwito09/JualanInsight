<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\Subscription;
use App\Services\MidtransService;
use Illuminate\Http\Request;

/** Hari 8-9 SaaS: halaman "Langganan Saya" + bayar via Midtrans Snap + webhook. */
class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $store = $request->user()->store;
        abort_if(! $store, 403, 'Akun ini belum punya toko.');

        $langganan = Subscription::where('store_id', $store->id)
            ->orderByDesc('created_at')
            ->get();

        return view('langganan.index', [
            'store' => $store,
            'langganan' => $langganan,
            'aktif' => $langganan->first(fn ($s) => $s->aktif()),
        ]);
    }

    /** Buat pembayaran baru lalu tampilkan Snap (QRIS / transfer bank). */
    public function bayar(Request $request, MidtransService $midtrans)
    {
        $store = $request->user()->store;
        abort_if(! $store, 403, 'Akun ini belum punya toko.');

        if (! $midtrans->terkonfigurasi()) {
            return back()->withErrors([
                'midtrans' => 'Pembayaran belum bisa dipakai: kunci Midtrans (MIDTRANS_SERVER_KEY / MIDTRANS_CLIENT_KEY) belum dipasang di .env. Isi dulu dari dashboard Midtrans (sandbox).',
            ]);
        }

        $subscription = Subscription::create([
            'store_id' => $store->id,
            'order_id' => 'JI-' . $store->id . '-' . now()->format('YmdHis') . '-' . bin2hex(random_bytes(3)),
            'plan' => Store::PLAN_PRO,
            'status' => Subscription::STATUS_MENUNGGU,
            'gross_amount' => Store::HARGA_PRO_PER_BULAN,
        ]);

        try {
            $snap = $midtrans->buatSnapToken($subscription);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['midtrans' => $e->getMessage()]);
        }

        return view('langganan.bayar', [
            'store' => $store,
            'subscription' => $subscription,
            'snap' => $snap,
            'snapJsUrl' => $midtrans->snapJsUrl(),
            'clientKey' => $midtrans->clientKey(),
        ]);
    }

    /** Webhook Midtrans — tanpa login & tanpa CSRF (diverifikasi signature). */
    public function webhook(Request $request, MidtransService $midtrans)
    {
        $payload = $request->all();

        if (! $midtrans->signatureValid($payload)) {
            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        $subscription = $midtrans->terapkanNotifikasi($payload);
        if (! $subscription) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        return response()->json(['message' => 'OK', 'status' => $subscription->status]);
    }
}
