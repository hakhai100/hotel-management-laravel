<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    protected $fillable = [
        'user_id',
        'sender_name',
        'sender_phone',
        'subject',
        'message',
        'admin_reply',
        'replied_by',
        'replied_at',
        'status',
        'customer_seen',
    ];

    protected $casts = [
        'replied_at' => 'datetime',
        'customer_seen' => 'boolean',
    ];
}