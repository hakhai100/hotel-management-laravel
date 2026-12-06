<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function admin(Request $request)
    {
        return $this->renderDashboard($request->user(), 'Admin Dashboard');
    }

    public function cashier(Request $request)
    {
        return $this->renderDashboard($request->user(), 'Cashier Dashboard');
    }

    public function customer(Request $request)
    {
        return $this->renderDashboard($request->user(), 'Customer Dashboard');
    }

    private function renderDashboard(User $user, string $roleTitle)
    {
        $isCustomer = $user->role_name === 'Customer';

        $totalBookings = $isCustomer
            ? Booking::where('user_id', $user->id)->where('status', '!=', 'CANCELLED')->count()
            : Booking::where('status', '!=', 'CANCELLED')->count();

        $cancelledBookingsCount = $isCustomer
            ? Booking::where('user_id', $user->id)->where('status', 'CANCELLED')->count()
            : Booking::where('status', 'CANCELLED')->count();

        $availableRoomsCount = Room::where('status', 'available')->count();
        $bookedRoomsCount = Room::where('status', 'booked')->count();
        $totalCustomersCount = User::where('role_name', 'Customer')->count();

        $receivedAmount = $isCustomer
            ? (float) Payment::where('status', 'PAID')
                ->whereHas('booking', fn ($q) => $q->where('user_id', $user->id)->where('status', '!=', 'CANCELLED'))
                ->sum('amount')
            : (float) Payment::where('status', 'PAID')
                ->whereHas('booking', fn ($q) => $q->where('status', '!=', 'CANCELLED'))
                ->sum('amount');

        $totalRevenue = $isCustomer
            ? (float) Booking::where('user_id', $user->id)->where('status', '!=', 'CANCELLED')->sum('total_amount')
            : (float) Booking::where('status', '!=', 'CANCELLED')->sum('total_amount');

        $totalExpenses = (float) Expense::sum('amount');
        $cancelledAmount = $isCustomer
            ? (float) Booking::where('user_id', $user->id)->where('status', 'CANCELLED')->sum('total_amount')
            : (float) Booking::where('status', 'CANCELLED')->sum('total_amount');

        // ចំណេញ / ខាត គណនាពី លុយទទួលបាន ដក ចំណាយ
        $netProfitOrLoss = $receivedAmount - $totalExpenses;

        $recentBookings = Booking::with(['room', 'payments'])
            ->when($isCustomer, fn ($q) => $q->where('user_id', $user->id))
            ->latest()
            ->take(5)
            ->get();

        $roomTypeCounts = Room::selectRaw('room_type, COUNT(*) as total')
            ->groupBy('room_type')
            ->pluck('total', 'room_type');

        return view('dashboard.index', [
            'roleTitle' => $roleTitle,
            'user' => $user,
            'totalBookings' => $totalBookings,
            'cancelledBookingsCount' => $cancelledBookingsCount,
            'availableRoomsCount' => $availableRoomsCount,
            'bookedRoomsCount' => $bookedRoomsCount,
            'totalCustomersCount' => $totalCustomersCount,
            'receivedAmount' => $receivedAmount,
            'totalRevenue' => $totalRevenue,
            'totalExpenses' => $totalExpenses,
            'cancelledAmount' => $cancelledAmount,
            'netProfitOrLoss' => $netProfitOrLoss,
            'recentBookings' => $recentBookings,
            'roomLabels' => $roomTypeCounts->keys()->values(),
            'roomData' => $roomTypeCounts->values(),
        ]);
    }
}