<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'role_name',
        'action',
        'subject_type',
        'subject_id',
        'description',
        'ip_address',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $action, ?string $description = null, ?Model $subject = null): void
    {
        $authUser = auth()->user();

        static::create([
            'user_id' => $authUser->id ?? null,
            'role_name' => $authUser->role_name ?? null,
            'action' => $action,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'ip_address' => request()?->ip(),
        ]);
    }
}