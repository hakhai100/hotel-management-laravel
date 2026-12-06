<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
protected $fillable = [
    'booking_id',
    'payment_code',
    'amount',
    'discount_amount',
    'received_amount',
    'change_amount',
    'payment_type',
    'payment_method',
    'status',
    'note',
    'paid_at',
];

protected $casts = [
    'amount' => 'decimal:2',
    'discount_amount' => 'decimal:2',
    'received_amount' => 'decimal:2',
    'change_amount' => 'decimal:2',
    'paid_at' => 'datetime',
];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', 'PAID');
    }

    public function getPaymentTypeLabelAttribute(): string
    {
        return $this->payment_type ?: 'Full';
    }
}