<?php

namespace App\Services;

use App\Models\Store;
use App\Models\Subscription;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Hari 8-9 SaaS: Midtrans Snap (QRIS + transfer bank).
 * Sandbox dulu — production hanya setelah ada warung beneran mau bayar.
 */
class MidtransService
{
    public function terkonfigurasi(): bool
    {
        return (bool) config('services.midtrans.server_key')
            && (bool) config('services.midtrans.client_key');
    }

    public function clientKey(): ?string
    {
        return config('services.midtrans.client_key');
    }

    public function snapJsUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    private function snapApiUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    /**
     * Minta Snap token ke Midtrans untuk satu pembayaran langganan.
     * @return array{token: string, redirect_url: string}
     */
    public function buatSnapToken(Subscription $subscription): array
    {
        $store = $subscription->store;
        $owner = $store->owner;

        $res = Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->post($this->snapApiUrl(), [
                'transaction_details' => [
                    'order_id' => $subscription->order_id,
                    'gross_amount' => $subscription->gross_amount,
                ],
                'item_details' => [[
                    'id' => 'pro-bulanan',
                    'price' => $subscription->gross_amount,
                    'quantity' => 1,
                    'name' => 'JualanInsight Pro — 1 bulan',
                ]],
                'customer_details' => [
                    'first_name' => $owner?->name ?? $store->nama,
                    'email' => $owner?->email,
                    'phone' => $store->telepon,
                ],
            ]);

        if (! $res->successful() || ! $res->json('token')) {
            Log::warning('Midtrans Snap gagal', ['order_id' => $subscription->order_id, 'body' => $res->body()]);
            throw new \RuntimeException('Midtrans tidak bisa membuat pembayaran sekarang. Coba lagi sebentar lagi.');
        }

        return ['token' => $res->json('token'), 'redirect_url' => $res->json('redirect_url')];
    }

    /** Verifikasi signature_key webhook: SHA512(order_id + status_code + gross_amount + server_key). */
    public function signatureValid(array $payload): bool
    {
        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            return false;
        }

        $diharapkan = hash('sha512', ($payload['order_id'] ?? '')
            . ($payload['status_code'] ?? '')
            . ($payload['gross_amount'] ?? '')
            . $serverKey);

        return hash_equals($diharapkan, (string) ($payload['signature_key'] ?? ''));
    }

    /**
     * Terapkan notifikasi webhook ke langganan + toko.
     * Idempotent: notifikasi settlement kedua tidak memperpanjang lagi.
     */
    public function terapkanNotifikasi(array $payload): ?Subscription
    {
        $subscription = Subscription::where('order_id', $payload['order_id'] ?? '')->first();
        if (! $subscription) {
            return null;
        }

        $status = $payload['transaction_status'] ?? '';
        $subscription->update([
            'transaction_status' => $status,
            'payment_type' => $payload['payment_type'] ?? $subscription->payment_type,
        ]);

        // capture (kartu kredit) hanya lunas bila fraud_status accept.
        $sukses = $status === 'settlement'
            || ($status === 'capture' && ($payload['fraud_status'] ?? '') === 'accept');
        if ($sukses && ! $subscription->lunas()) {
            $subscription->update([
                'status' => Subscription::STATUS_LUNAS,
                'paid_until' => now()->addDays(30),
            ]);
            $store = $subscription->store;
            $store->update(['plan' => Store::PLAN_PRO, 'status' => Store::STATUS_AKTIF]);
            Log::info('Langganan Pro aktif via Midtrans', ['order_id' => $subscription->order_id, 'store_id' => $store->id]);
        } elseif ($status === 'pending') {
            $subscription->update(['status' => Subscription::STATUS_MENUNGGU]);
        } elseif (in_array($status, ['deny', 'cancel'], true)) {
            $subscription->update(['status' => Subscription::STATUS_BATAL]);
        } elseif ($status === 'expire') {
            $subscription->update(['status' => Subscription::STATUS_KEDALUWARSA]);
        }

        return $subscription->fresh();
    }
}
