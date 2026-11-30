<?php

namespace App\Mail;

use App\Models\Store;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Hari 10 SaaS: pengingat masa aktif lewat email.
 * Jenis: h3 (3 hari lagi), h1 (besok), habis (hari ini), dibekukan.
 */
class LanggananReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Store $store, public string $jenis) {}

    public function envelope(): \Illuminate\Mail\Mailables\Envelope
    {
        $subjek = match ($this->jenis) {
            'h3' => "Trial {$this->store->nama} berakhir 3 hari lagi — upgrade ke Pro",
            'h1' => "Trial {$this->store->nama} berakhir besok — upgrade ke Pro",
            'habis' => "Masa trial {$this->store->nama} sudah habis",
            'dibekukan' => "Akun {$this->store->nama} dibekukan — data tersimpan 30 hari",
            default => "Pengingat langganan {$this->store->nama}",
        };

        return new \Illuminate\Mail\Mailables\Envelope(subject: $subjek);
    }

    public function content(): \Illuminate\Mail\Mailables\Content
    {
        return new \Illuminate\Mail\Mailables\Content(view: 'emails.langganan-reminder');
    }
}
