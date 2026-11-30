<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_LUNAS = 'lunas';
    public const STATUS_KEDALUWARSA = 'kedaluwarsa';
    public const STATUS_BATAL = 'batal';

    protected $fillable = [
        'store_id',
        'order_id',
        'plan',
        'status',
        'gross_amount',
        'payment_type',
        'transaction_status',
        'paid_until',
    ];

    protected $casts = [
        'paid_until' => 'datetime',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function lunas(): bool
    {
        return $this->status === self::STATUS_LUNAS;
    }

    /** Masih dalam masa aktif (lunas dan belum lewat paid_until). */
    public function aktif(): bool
    {
        return $this->lunas()
            && $this->paid_until
            && $this->paid_until->isFuture();
    }
}
