<?php

namespace App\Mail;

use App\Models\Store;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Moderasi admin (1 Des 2026): beri tahu pemilik bahwa tokonya diblokir. */
class TokoDiblokirMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Store $store) {}

    public function envelope(): \Illuminate\Mail\Mailables\Envelope
    {
        return new \Illuminate\Mail\Mailables\Envelope(subject: "Toko {$this->store->nama} diblokir oleh admin JualanInsight");
    }

    public function content(): \Illuminate\Mail\Mailables\Content
    {
        return new \Illuminate\Mail\Mailables\Content(view: 'emails.toko-diblokir');
    }
}
