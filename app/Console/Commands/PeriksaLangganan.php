<?php

namespace App\Console\Commands;

use App\Mail\LanggananReminderMail;
use App\Models\AuditLog;
use App\Models\Store;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Hari 10 SaaS: pengingat & pembekuan langganan. Dijalankan harian (08:00).
 * - H-3 / H-1 / habis: kirim email pengingat (tepat di hari itu saja,
 *   jadi tidak terkirim dua kali).
 * - Telat 1-2 hari: status jadi 'telat' (masih bisa transaksi).
 * - Telat >= 3 hari: status jadi 'dibekukan' + email (bisa login, tidak
 *   bisa tambah transaksi; data tersimpan 30 hari, tidak dihapus otomatis).
 */
class PeriksaLangganan extends Command
{
    protected $signature = 'app:periksa-langganan';

    protected $description = 'Kirim pengingat masa aktif dan bekukan toko yang telat bayar.';

    public function handle(): int
    {
        $dikirim = 0;
        $dibekukan = 0;

        foreach (Store::with('owner')->get() as $store) {
            $sisa = $store->sisaHari();
            // Toko diblokir admin dilewati: status blokir tidak boleh
            // tertimpa pembekuan telat bayar, dan tidak ada pengingat.
            if ($sisa === null || $store->isDibekukan() || $store->isDiblokir()) {
                continue;
            }

            $owner = $store->owner;
            if ($sisa === 3 || $sisa === 1 || $sisa === 0) {
                $jenis = $sisa === 3 ? 'h3' : ($sisa === 1 ? 'h1' : 'habis');
                if ($owner && ! $this->sudahDikirimHariIni($store, $jenis)) {
                    Mail::to($owner->email)->send(new LanggananReminderMail($store, $jenis));
                    AuditLog::record($owner, 'pengingat_langganan', "[{$jenis}] Pengingat masa aktif dikirim ke {$owner->email}.", $store->id);
                    $dikirim++;
                }
            }

            if ($sisa < 0 && $store->status !== Store::STATUS_TELAT && $store->hariTelat() < 3) {
                $store->update(['status' => Store::STATUS_TELAT]);
            }

            if ($store->hariTelat() >= 3) {
                $store->update(['status' => Store::STATUS_DIBEKUKAN]);
                $dibekukan++;
                if ($owner && ! $this->sudahDikirimHariIni($store, 'dibekukan')) {
                    Mail::to($owner->email)->send(new LanggananReminderMail($store, 'dibekukan'));
                    AuditLog::record($owner, 'pengingat_langganan', "[dibekukan] Pengingat pembekuan dikirim ke {$owner->email}.", $store->id);
                    $dikirim++;
                }
            }
        }

        $this->info("Pengingat terkirim: {$dikirim}, toko dibekukan: {$dibekukan}.");

        return self::SUCCESS;
    }

    /** Pengingat jenis ini sudah dikirim hari ini? (dicatat di audit log). */
    private function sudahDikirimHariIni(Store $store, string $jenis): bool
    {
        return AuditLog::where('store_id', $store->id)
            ->where('aksi', 'pengingat_langganan')
            ->whereDate('created_at', today())
            ->where('detail', 'like', "[{$jenis}]%")
            ->exists();
    }
}
