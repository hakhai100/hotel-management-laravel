<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use Illuminate\Http\Request;

class FrontDeskController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (!in_array($user->role_name, ['Admin', 'Cashier'], true)) {
            abort(403);
        }

        $today = now()->toDateString();

        $arrivalsToday = Booking::with('room')
            ->whereDate('check_in', '<=', $today)
            ->whereNotIn('status', ['CHECKED_IN', 'CHECKED_OUT', 'CANCELLED'])
            ->orderBy('check_in')
            ->get();

        $departuresToday = Booking::with('room')
            ->whereDate('check_out', '<=', $today)
            ->where('status', 'CHECKED_IN')
            ->orderBy('check_out')
            ->get();

        $housekeepingRooms = Room::whereIn('status', ['cleaning', 'dirty'])
            ->orderBy('room_number')
            ->get();

        return view('frontdesk.index', compact('arrivalsToday', 'departuresToday', 'housekeepingRooms', 'today'));
    }
}