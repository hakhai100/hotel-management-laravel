<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $fillable = [
        'booking_code',
        'user_id',
        'room_id',
        'guest_name',
        'guest_email',
        'guest_phone',
        'aadhar_number',
        'check_in',
        'check_out',
        'total_amount',
        'status',
        'total_amount',
        'discount_amount',
        'status',
    ];

    protected $casts = [
        'check_in' => 'date',
        'check_out' => 'date',
        'total_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    public function getPaidAmountAttribute(): float
    {
        if ($this->relationLoaded('payments')) {
            return (float) $this->payments->where('status', 'PAID')->sum('amount');
        }

        return (float) $this->payments()->where('status', 'PAID')->sum('amount');
    }

    public function getBalanceDueAttribute(): float
    {
        return max(0, round((float) $this->total_amount - $this->paid_amount, 2));
    }
    public function extraCharges(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BookingExtraCharge::class)->latest();
    }

    public function getExtraChargesTotalAttribute(): float
    {
        if ($this->relationLoaded('extraCharges')) {
            return (float) $this->extraCharges->sum('amount');
        }

        return (float) $this->extraCharges()->sum('amount');
    }

    public function getPaymentStatusAttribute(): string
    {
        $paid = $this->paid_amount;
        $total = (float) $this->total_amount;

        if ($paid <= 0) {
            return 'UNPAID';
        }

        if ($paid < $total) {
            return 'PARTIAL';
        }

        return 'PAID';
    }
}