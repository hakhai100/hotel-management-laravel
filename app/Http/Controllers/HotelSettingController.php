<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\HotelSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class HotelSettingController extends Controller
{
    public function edit(Request $request)
    {
        if (($request->user()->role_name ?? '') !== 'Admin') {
            abort(403);
        }

        $setting = HotelSetting::first();

        $viewName = view()->exists('settings.edit')
            ? 'settings.edit'
            : (view()->exists('hotel-settings.edit') ? 'hotel-settings.edit' : 'settings.edit');

        return view($viewName, [
            'setting' => $setting,
            'hotelSetting' => $setting,
        ]);
    }

    public function update(Request $request)
    {
        if (($request->user()->role_name ?? '') !== 'Admin') {
            abort(403);
        }

        $validated = $request->validate([
            'hotel_name' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'location_details' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'currency_symbol' => ['nullable', 'string', 'max:10'],
            'exchange_rate' => ['nullable', 'numeric', 'min:1'],
            'check_in_time' => ['nullable', 'string', 'max:20'],
            'check_out_time' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $setting = HotelSetting::first() ?? new HotelSetting();

        foreach ($validated as $key => $val) {
            if ($key === 'location_details' && !Schema::hasColumn('hotel_settings', 'location_details')) {
                continue;
            }
            if (!Schema::hasColumn('hotel_settings', $key)) {
                continue;
            }
            $setting->{$key} = $val;
        }

        $setting->save();

        if (class_exists(ActivityLog::class)) {
            ActivityLog::record(
                'HOTEL_SETTINGS_UPDATED',
                'Updated hotel settings.',
                $setting
            );
        }

        return back()->with('success', 'Hotel settings updated successfully.');
    }

    public function updateLocation(Request $request)
    {
        if (($request->user()->role_name ?? '') !== 'Admin') {
            abort(403);
        }

        $validated = $request->validate([
            'address' => ['nullable', 'string', 'max:255'],
            'location_details' => ['nullable', 'string', 'max:1000'],
        ]);

        $setting = HotelSetting::first() ?? new HotelSetting();

        $setting->address = trim((string) ($validated['address'] ?? '')) ?: null;
        if (Schema::hasColumn('hotel_settings', 'location_details')) {
            $setting->location_details = trim((string) ($validated['location_details'] ?? '')) ?: null;
        }
        $setting->save();

        if (class_exists(ActivityLog::class)) {
            ActivityLog::record(
                'HOTEL_LOCATION_UPDATED',
                'Updated hotel location to: ' . ($setting->address ?? 'Cleared'),
                $setting
            );
        }

        return back()->with('success', 'Hotel location has been saved successfully.');
    }

    public function clearLocation(Request $request)
    {
        if (($request->user()->role_name ?? '') !== 'Admin') {
            abort(403);
        }

        $setting = HotelSetting::first();
        if ($setting) {
            $setting->address = null;
            if (Schema::hasColumn('hotel_settings', 'location_details')) {
                $setting->location_details = null;
            }
            $setting->save();

            if (class_exists(ActivityLog::class)) {
                ActivityLog::record(
                    'HOTEL_LOCATION_CLEARED',
                    'Cleared hotel location address.',
                    $setting
                );
            }
        }

        return back()->with('success', 'Hotel location has been cleared.');
    }
}