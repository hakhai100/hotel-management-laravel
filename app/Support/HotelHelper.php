<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\HotelSetting;

class HotelHelper
{
    public static function setting(): HotelSetting
    {
        return HotelSetting::first() ?? HotelSetting::create([
            'hotel_name' => 'Grand Hotel',
            'currency_symbol' => '$',
            'check_in_time' => '14:00',
            'check_out_time' => '12:00',
        ]);
    }

    public static function log(string $action, string $description, ?object $subject = null): void
    {
        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject->id ?? null,
            'description' => $description,
        ]);
    }
}