<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingExtraCharge;
use App\Models\HotelSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingExtraChargeController extends Controller
{
    public function store(Request $request, Booking $booking)
    {
        $user = $request->user();
        if (!in_array($user->role_name, ['Admin', 'Cashier'], true)) {
            abort(403);
        }

        if ($booking->status === 'CANCELLED') {
            return back()->withErrors(['extra_charge' => 'មិនអាចបន្ថែមថ្លៃចំណាយលើ Booking ដែលបានលុបចោលទេ។']);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:80'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'unit_price' => ['required', 'numeric', 'min:0.01'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $qty = (int) $validated['quantity'];
        $unitPrice = (float) $validated['unit_price'];
        $lineAmount = round($qty * $unitPrice, 2);

        DB::transaction(function () use ($booking, $user, $validated, $qty, $unitPrice, $lineAmount) {
            BookingExtraCharge::create([
                'booking_id' => $booking->id,
                'user_id' => $user->id,
                'title' => $validated['title'],
                'category' => $validated['category'],
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'amount' => $lineAmount,
                'note' => $validated['note'] ?? null,
            ]);

            $booking->increment('total_amount', $lineAmount);
        });

        $setting = HotelSetting::current();
        return back()->with(
            'success',
            "បានបន្ថែមថ្លៃចំណាយ ({$validated['title']}) {$setting->formatMoney($lineAmount)} ចូលវិក្កយបត្រ {$booking->booking_code}។"
        );
    }

    public function destroy(Request $request, Booking $booking, BookingExtraCharge $extraCharge)
    {
        $user = $request->user();
        if (!in_array($user->role_name, ['Admin', 'Cashier'], true)) {
            abort(403);
        }

        if ($extraCharge->booking_id !== $booking->id) {
            abort(404);
        }

        DB::transaction(function () use ($booking, $extraCharge) {
            $amount = (float) $extraCharge->amount;
            $extraCharge->delete();

            $newTotal = max(0, round((float) $booking->total_amount - $amount, 2));
            $booking->update(['total_amount' => $newTotal]);
        });

        return back()->with('success', 'បានលុបថ្លៃចំណាយបន្ថែម និងកែតម្រូវវិក្កយបត្ររួចរាល់។');
    }
}