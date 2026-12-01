<?php

namespace App\Services;

use App\Models\Store;
use App\Models\Subscription;
use Illuminate\Support\Collection;

/**
 * Hari 11 SaaS: metrik bisnis untuk dashboard bos (admin platform).
 * Semua angka dihitung dari data — tidak ada angka ketik manual.
 */
class MetrikBisnis
{
    /** Toko Pro yang langganannya masih aktif (lunas & paid_until belum lewat). */
    public static function tokoProAktif(): Collection
    {
        return Store::where('plan', Store::PLAN_PRO)
            ->whereHas('subscriptions', function ($q) {
                $q->where('status', Subscription::STATUS_LUNAS)
                    ->whereDate('paid_until', '>=', today());
            })
            ->get();
    }

    /** MRR = toko Pro aktif × Rp49.000. */
    public static function mrr(): int
    {
        return self::tokoProAktif()->count() * Store::HARGA_PRO_PER_BULAN;
    }

    /**
     * Toko yang mau churn: trial yang berakhir <= 3 hari lagi (atau sudah
     * telat) dan Pro yang paid_until-nya <= 7 hari lagi (atau sudah telat),
     * kecuali yang sudah dibekukan.
     */
    public static function tokoMauChurn(): Collection
    {
        return Store::where('status', '!=', Store::STATUS_DIBEKUKAN)
            ->where('status', '!=', Store::STATUS_DIBLOKIR)
            ->get()
            ->filter(function (Store $store) {
                $sisa = $store->sisaHari();
                if ($sisa === null) {
                    return false;
                }

                return $store->plan === Store::PLAN_PRO ? $sisa <= 7 : $sisa <= 3;
            })
            ->map(function (Store $store) {
                $store->sisa_hari = $store->sisaHari();
                $store->alasan_churn = $store->plan === Store::PLAN_PRO
                    ? 'Pro habis'
                    : 'Trial habis';

                return $store;
            })
            ->sortBy('sisa_hari')
            ->values();
    }

    public static function ringkasan(): array
    {
        $perStatus = Store::selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $baruBulanIni = Subscription::where('status', Subscription::STATUS_LUNAS)
            ->where('created_at', '>=', now()->startOfMonth())
            ->get();

        return [
            'toko_per_status' => [
                'trial' => (int) ($perStatus[Store::STATUS_TRIAL] ?? 0),
                'aktif' => (int) ($perStatus[Store::STATUS_AKTIF] ?? 0),
                'telat' => (int) ($perStatus[Store::STATUS_TELAT] ?? 0),
                'dibekukan' => (int) ($perStatus[Store::STATUS_DIBEKUKAN] ?? 0),
                'diblokir' => (int) ($perStatus[Store::STATUS_DIBLOKIR] ?? 0),
            ],
            'total_toko' => Store::count(),
            'toko_pro_aktif' => self::tokoProAktif()->count(),
            'mrr' => self::mrr(),
            'toko_mau_churn' => self::tokoMauChurn(),
            'langganan_baru_bulan_ini' => $baruBulanIni->count(),
            'pendapatan_bulan_ini' => (int) $baruBulanIni->sum('gross_amount'),
            'total_pendapatan' => (int) Subscription::where('status', Subscription::STATUS_LUNAS)->sum('gross_amount'),
            'semua_toko' => Store::with('owner')->orderBy('status')->orderBy('nama')->get(),
        ];
    }
}
