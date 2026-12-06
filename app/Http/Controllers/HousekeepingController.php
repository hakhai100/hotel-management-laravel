<?php

namespace App\Http\Controllers;

use App\Models\HotelSetting;
use App\Models\Room;
use Illuminate\Http\Request;

class HousekeepingController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = strtolower(trim((string) $request->query('status', 'all_tasks')));
        $search = trim((string) $request->query('search', ''));

        $hotelSetting = HotelSetting::first();

        $allRooms = Room::orderBy('room_number')->get();

        $counts = [
            'all_tasks'   => $allRooms->whereIn('status', ['cleaning', 'dirty', 'maintenance'])->count(),
            'cleaning'    => $allRooms->where('status', 'cleaning')->count(),
            'dirty'       => $allRooms->where('status', 'dirty')->count(),
            'maintenance' => $allRooms->where('status', 'maintenance')->count(),
            'available'   => $allRooms->where('status', 'available')->count(),
            'booked'      => $allRooms->where('status', 'booked')->count(),
        ];

        $query = Room::query()->orderBy('room_number');

        if ($statusFilter === 'all_tasks') {
            $query->whereIn('status', ['cleaning', 'dirty', 'maintenance']);
        } elseif (in_array($statusFilter, ['cleaning', 'dirty', 'maintenance', 'available', 'booked'], true)) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('room_number', 'like', "%{$search}%")
                  ->orWhere('room_type', 'like', "%{$search}%");
            });
        }

        $rooms = $query->get();

        return view('housekeeping.index', compact(
            'rooms',
            'hotelSetting',
            'statusFilter',
            'search',
            'counts'
        ));
    }
}