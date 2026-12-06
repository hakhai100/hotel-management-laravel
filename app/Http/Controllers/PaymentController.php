<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\HotelSetting;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PaymentController extends Controller
{
    public function store(Request $request, Booking $booking)
    {
        $user = $request->user();

        if ($user->role_name === 'Customer' && $booking->user_id !== $user->id) {
            abort(403);
        }

        if ($booking->status === 'CANCELLED') {
            return back()->withErrors(['payment' => 'Booking នេះត្រូវបានលុបចោល មិនអាចបង់លុយបានទេ។']);
        }

        $paidBefore = (float) $booking->payments()->where('status', 'PAID')->sum('amount');
        $remaining = max(0, round((float) $booking->total_amount - $paidBefore, 2));

        if ($remaining <= 0) {
            return back()->withErrors(['payment' => 'Booking នេះបានបង់គ្រប់ចំនួនរួចហើយ។']);
        }

        $validated = $request->validate([
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_type' => ['nullable', 'in:Deposit,Partial,Full'],
            'payment_method' => ['required', 'in:Cash,ABA/KHQR,Card,Bank Transfer,QR'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $discountPercent = round(min(100, max(0, (float) ($validated['discount_percent'] ?? 0))), 2);
        $discountUsd = round(min($remaining, $remaining * ($discountPercent / 100)), 2);

        $tendered = round((float) $validated['amount'], 2);
        $netBeforePayment = max(0, round($remaining - $discountUsd, 2));

        if ($validated['payment_method'] !== 'Cash' && $tendered > $netBeforePayment) {
            $tendered = $netBeforePayment;
        }

        $setting = HotelSetting::current();

        $result = DB::transaction(function () use (
            $booking,
            $user,
            $validated,
            $paidBefore,
            $remaining,
            $discountPercent,
            $discountUsd,
            $tendered
        ) {
            $effectiveRemaining = $remaining;
            $updatedTotal = (float) $booking->total_amount;

            if ($discountUsd > 0) {
                $updatedTotal = max(0, round($updatedTotal - $discountUsd, 2));
                $bookingUpdate = ['total_amount' => $updatedTotal];
                if (Schema::hasColumn('bookings', 'discount_amount')) {
                    $bookingUpdate['discount_amount'] = round((float) ($booking->discount_amount ?? 0) + $discountUsd, 2);
                }
                $booking->update($bookingUpdate);
                $effectiveRemaining = max(0, round($updatedTotal - $paidBefore, 2));
            }

            $appliedPaid = min($tendered, $effectiveRemaining);
            $changeUsd = max(0, round($tendered - $appliedPaid, 2));
            $newPaid = round($paidBefore + $appliedPaid, 2);

            $paymentType = $validated['payment_type']
                ?? ($newPaid >= $updatedTotal ? 'Full' : ($paidBefore > 0 ? 'Partial' : 'Deposit'));

            $nextNum = (Payment::max('id') ?? 0) + 1;
            $paymentCode = 'PAY-' . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);

            $noteParts = [];
            if (!empty($validated['note'])) {
                $noteParts[] = trim((string) $validated['note']);
            }
            if ($discountUsd > 0) {
                $discLabel = rtrim(rtrim(number_format($discountPercent, 2), '0'), '.');
                $noteParts[] = "Discount {$discLabel}%: $" . number_format($discountUsd, 2);
            }
            if ($changeUsd > 0) {
                $noteParts[] = 'Cash Received: $' . number_format($tendered, 2) . ' | Change: $' . number_format($changeUsd, 2);
            }

            $payload = [
                'payment_code' => $paymentCode,
                'booking_id' => $booking->id,
                'user_id' => $user->id,
                'amount' => $appliedPaid,
                'payment_type' => $paymentType,
                'payment_method' => $validated['payment_method'],
                'status' => 'PAID',
                'note' => implode(' · ', $noteParts) ?: null,
                'paid_at' => now(),
            ];

            if (Schema::hasColumn('payments', 'discount_amount')) {
                $payload['discount_amount'] = $discountUsd;
            }
            if (Schema::hasColumn('payments', 'received_amount')) {
                $payload['received_amount'] = $tendered;
            }
            if (Schema::hasColumn('payments', 'change_amount')) {
                $payload['change_amount'] = $changeUsd;
            }

            Payment::create($payload);

            if ($newPaid >= $updatedTotal && $booking->status === 'INACTIVE') {
                $booking->update(['status' => 'ACTIVE']);
            }

            return [
                'paymentCode' => $paymentCode,
                'paymentType' => $paymentType,
                'appliedPaid' => $appliedPaid,
                'discountPercent' => $discountPercent,
                'discountUsd' => $discountUsd,
                'changeUsd' => $changeUsd,
            ];
        });

        $formattedAmount = $setting->formatMoney($result['appliedPaid']);
        $msg = "បានបង់ប្រាក់ ({$result['paymentType']} / {$validated['payment_method']}) ដោយជោគជ័យ ({$result['paymentCode']}) — {$formattedAmount}";

        if ($result['discountUsd'] > 0) {
            $discLabel = rtrim(rtrim(number_format($result['discountPercent'], 2), '0'), '.');
            $msg .= " · Discount {$discLabel}% (" . $setting->formatMoney($result['discountUsd']) . ')';
        }
        if ($result['changeUsd'] > 0) {
            $msg .= ' · អាប់ជូនភ្ញៀវ: ' . $setting->formatMoney($result['changeUsd']);
        }

        return back()->with('success', $msg);
    }
}