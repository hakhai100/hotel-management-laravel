<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingCharge extends Model
{
    protected $fillable = ['booking_id', 'label', 'amount'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}