<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $isCustomer = $user->role_name === 'Customer';

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $roomType = trim((string) $request->query('room_type', ''));
        $fromDate = trim((string) $request->query('from_date', ''));
        $toDate = trim((string) $request->query('to_date', ''));

        $availableRooms = Room::where('status', 'available')
            ->with(['bookings' => function ($q) {
                $q->whereNotIn('status', ['CANCELLED', 'CHECKED_OUT'])->orderBy('check_in');
            }])
            ->orderBy('room_number')
            ->get();

        $cleaningRooms = Room::where('status', 'cleaning')
            ->orderBy('room_number')
            ->get();

        $roomTypes = Room::whereNotNull('room_type')
            ->where('room_type', '!=', '')
            ->distinct()
            ->orderBy('room_type')
            ->pluck('room_type');

        $cancelledCount = Booking::where('status', 'CANCELLED')->count();

        $query = Booking::with(['room', 'payments', 'extraCharges'])
            ->when($isCustomer, fn ($q) => $q->where('user_id', $user->id))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('booking_code', 'like', "%{$search}%")
                        ->orWhere('guest_name', 'like', "%{$search}%")
                        ->orWhere('guest_email', 'like', "%{$search}%")
                        ->orWhere('guest_phone', 'like', "%{$search}%")
                        ->orWhereHas('room', fn ($rq) => $rq->where('room_number', 'like', "%{$search}%")
                            ->orWhere('room_type', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '' && $status !== 'ALL', fn ($q) => $q->where('status', $status))
            ->when($roomType !== '' && $roomType !== 'ALL', function ($q) use ($roomType) {
                $q->whereHas('room', fn ($rq) => $rq->where('room_type', $roomType));
            })
            ->when($fromDate !== '', fn ($q) => $q->whereDate('check_in', '>=', $fromDate))
            ->when($toDate !== '', fn ($q) => $q->whereDate('check_in', '<=', $toDate))
            ->latest();

        if ($request->query('export') === 'csv') {
            $rows = $query->get();
            $filename = 'bookings-report-' . now()->format('Y-m-d') . '.csv';

            return response()->stream(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM for Excel & Khmer

                fputcsv($out, [
                    'Booking ID',
                    'Guest Name',
                    'Email',
                    'Phone',
                    'Room Number',
                    'Room Type',
                    'Check-in',
                    'Check-out',
                    'Total Amount',
                    'Paid Amount',
                    'Status',
                ]);

                foreach ($rows as $b) {
                    $paid = (float) $b->payments->where('status', 'PAID')->sum('amount');

                    fputcsv($out, [
                        $b->booking_code,
                        $b->guest_name,
                        $b->guest_email,
                        $b->guest_phone ?? '-',
                        $b->room->room_number ?? '-',
                        $b->room->room_type ?? '-',
                        optional($b->check_in)->format('Y-m-d'),
                        optional($b->check_out)->format('Y-m-d'),
                        number_format((float) $b->total_amount, 2, '.', ''),
                        number_format($paid, 2, '.', ''),
                        $b->status,
                    ]);
                }

                fclose($out);
            }, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        $bookings = $query->paginate(10)->withQueryString();

        return view('bookings.index', compact(
            'availableRooms',
            'cleaningRooms',
            'bookings',
            'roomTypes',
            'cancelledCount',
            'search',
            'status',
            'roomType',
            'fromDate',
            'toDate'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'guest_name' => ['required', 'string', 'max:150'],
            'guest_email' => ['required', 'email', 'max:150'],
            'guest_phone' => ['nullable', 'string', 'max:50'],
            'aadhar_number' => ['nullable', 'string', 'max:50'],
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date', 'after:check_in'],
        ]);

        $roomCheck = Room::findOrFail($validated['room_id']);
        if (in_array($roomCheck->status, ['maintenance', 'dirty'], true)) {
            return back()
                ->withInput()
                ->withErrors([
                    'room_id' => "បន្ទប់ {$roomCheck->room_number} កំពុងស្ថិតក្នុងស្ថានភាព " . strtoupper($roomCheck->status) . " មិនអាចកក់បានទេ។",
                ]);
        }

        $checkIn = Carbon::parse($validated['check_in'])->toDateString();
        $checkOut = Carbon::parse($validated['check_out'])->toDateString();

        $hasOverlap = Booking::where('room_id', $validated['room_id'])
            ->whereNotIn('status', ['CANCELLED', 'CHECKED_OUT'])
            ->where('check_in', '<', $checkOut)
            ->where('check_out', '>', $checkIn)
            ->exists();

        if ($hasOverlap) {
            return back()
                ->withInput()
                ->withErrors([
                    'check_in' => "បន្ទប់នេះត្រូវបានកក់រួចរាល់ក្នុងចន្លោះថ្ងៃ {$checkIn} ដល់ {$checkOut}។ សូមជ្រើសថ្ងៃផ្សេង ឬបន្ទប់ផ្សេង។",
                ]);
        }

        $booking = DB::transaction(function () use ($request, $validated, $checkIn, $checkOut) {
            $room = Room::findOrFail($validated['room_id']);
            $nights = max(1, Carbon::parse($checkIn)->diffInDays(Carbon::parse($checkOut)));
            $totalAmount = $nights * (float) $room->price_per_night;

            $nextNum = (Booking::max('id') ?? 0) + 1;
            $bookingCode = 'BK-' . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT) . '-' . strtoupper(Str::random(2));

            $created = Booking::create([
                'booking_code' => $bookingCode,
                'user_id' => $request->user()->id,
                'room_id' => $room->id,
                'guest_name' => $validated['guest_name'],
                'guest_email' => $validated['guest_email'],
                'guest_phone' => $validated['guest_phone'] ?? null,
                'aadhar_number' => $validated['aadhar_number'] ?? null,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'total_amount' => $totalAmount,
                'status' => 'INACTIVE',
            ]);

            $room->update(['status' => 'booked']);

            ActivityLog::record(
                'BOOKING_CREATED',
                "Created booking {$created->booking_code} for {$created->guest_name} (Room {$room->room_number}, {$checkIn} to {$checkOut})",
                $created
            );

            return $created;
        });

        return redirect()
            ->route('bookings.index')
            ->with('success', 'បានបង្កើត Booking (' . $booking->booking_code . ') ដោយជោគជ័យ។');
    }

    public function storePayment(Request $request, Booking $booking)
    {
        $validated = $request->validate([
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_type' => ['required', 'string', 'max:30'],
            'payment_method' => ['required', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $paidSoFar = (float) $booking->payments()->where('status', 'PAID')->sum('amount');
        $currentTotal = (float) $booking->total_amount;
        $currentDue = max(0, round($currentTotal - $paidSoFar, 2));

        if ($currentDue <= 0) {
            return back()->withErrors([
                'amount' => "Booking {$booking->booking_code} បានបង់ប្រាក់គ្រប់ចំនួនរួចរាល់ហើយ។",
            ]);
        }

        $discountPercent = round((float) ($validated['discount_percent'] ?? 0), 2);
        $discountPercent = min(100, max(0, $discountPercent));
        $discount = round($currentDue * ($discountPercent / 100), 2);
        if ($discount > $currentDue) {
            $discount = $currentDue;
        }

        $tendered = round((float) $validated['amount'], 2);
        if ($validated['payment_method'] !== 'Cash' && $tendered > ($currentDue - $discount)) {
            $tendered = max(0, round($currentDue - $discount, 2));
        }

        $result = DB::transaction(function () use (
            $booking,
            $validated,
            $paidSoFar,
            $currentTotal,
            $currentDue,
            $discountPercent,
            $discount,
            $tendered
        ) {
            $effectiveDue = $currentDue;

            if ($discount > 0) {
                $bookingUpdate = [
                    'total_amount' => max(0, round($currentTotal - $discount, 2)),
                ];
                if (Schema::hasColumn('bookings', 'discount_amount')) {
                    $bookingUpdate['discount_amount'] = round((float) ($booking->discount_amount ?? 0) + $discount, 2);
                }
                $booking->update($bookingUpdate);
                $effectiveDue = max(0, round((float) $booking->total_amount - $paidSoFar, 2));
            }

            $appliedPaid = min($tendered, $effectiveDue);
            $changeAmount = max(0, round($tendered - $appliedPaid, 2));

            $noteParts = [];
            if (!empty($validated['note'])) {
                $noteParts[] = trim((string) $validated['note']);
            }
            if ($discount > 0) {
                $discLabel = rtrim(rtrim(number_format($discountPercent, 2), '0'), '.');
                $noteParts[] = "Discount {$discLabel}%: $" . number_format($discount, 2);
            }
            if ($changeAmount > 0) {
                $noteParts[] = 'Cash Received: $' . number_format($tendered, 2) . ' | Change: $' . number_format($changeAmount, 2);
            }

            $paymentPayload = [
                'booking_id' => $booking->id,
                'payment_code' => 'PAY-' . strtoupper(Str::random(8)),
                'amount' => $appliedPaid,
                'payment_type' => $validated['payment_type'],
                'payment_method' => $validated['payment_method'],
                'status' => 'PAID',
                'note' => implode(' · ', $noteParts) ?: null,
                'paid_at' => now(),
            ];

            if (Schema::hasColumn('payments', 'discount_amount')) {
                $paymentPayload['discount_amount'] = $discount;
            }
            if (Schema::hasColumn('payments', 'received_amount')) {
                $paymentPayload['received_amount'] = $tendered;
            }
            if (Schema::hasColumn('payments', 'change_amount')) {
                $paymentPayload['change_amount'] = $changeAmount;
            }

            Payment::create($paymentPayload);

            $remainingDue = max(0, round($effectiveDue - $appliedPaid, 2));
            if ($remainingDue <= 0 && $booking->status === 'INACTIVE') {
                $booking->update(['status' => 'ACTIVE']);
            }

            ActivityLog::record(
                'PAYMENT_RECORDED',
                "Recorded payment of \${$appliedPaid} (Discount {$discountPercent}% = \${$discount}, Cash: \${$tendered}, Change: \${$changeAmount}) for booking {$booking->booking_code}",
                $booking
            );

            return [
                'appliedPaid' => $appliedPaid,
                'discountPercent' => $discountPercent,
                'discount' => $discount,
                'changeAmount' => $changeAmount,
            ];
        });

        $msg = 'បានកត់ត្រាការបង់ប្រាក់ $' . number_format($result['appliedPaid'], 2) . ' រួចរាល់!';
        if ($result['discount'] > 0) {
            $discLabel = rtrim(rtrim(number_format($result['discountPercent'], 2), '0'), '.');
            $msg .= " (បញ្ចុះតម្លៃ {$discLabel}%: $" . number_format($result['discount'], 2) . ')';
        }
        if ($result['changeAmount'] > 0) {
            $msg .= ' — ប្រាក់ត្រូវអាប់ជូនភ្ញៀវវិញ: $' . number_format($result['changeAmount'], 2);
        }

        return back()->with('success', $msg);
    }

    public function updateStatus(Request $request, Booking $booking)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:INACTIVE,ACTIVE,CHECKED_IN,CHECKED_OUT,CANCELLED'],
        ]);

        $oldStatus = $booking->status;

        DB::transaction(function () use ($booking, $validated, $oldStatus) {
            $updateData = ['status' => $validated['status']];
            if ($validated['status'] === 'CANCELLED' && Schema::hasColumn('bookings', 'cancelled_seen_at')) {
                $updateData['cancelled_seen_at'] = null;
            }

            $booking->update($updateData);

            if ($booking->room) {
                if ($validated['status'] === 'CHECKED_OUT') {
                    $booking->room->update(['status' => 'cleaning']);
                } elseif ($validated['status'] === 'CANCELLED') {
                    $booking->room->update(['status' => 'available']);
                } elseif (in_array($validated['status'], ['ACTIVE', 'CHECKED_IN'], true)) {
                    $booking->room->update(['status' => 'booked']);
                }
            }

            ActivityLog::record(
                'BOOKING_STATUS_UPDATED',
                "Updated booking {$booking->booking_code} status from {$oldStatus} to {$validated['status']}",
                $booking
            );
        });

        return back()->with('success', 'បានកែប្រែស្ថានភាព Booking។');
    }

    public function quickStatus(Request $request, Booking $booking, string $action)
    {
        $user = $request->user();
        if (!in_array($user->role_name, ['Admin', 'Cashier'], true)) {
            abort(403);
        }

        $targetStatus = match (strtolower($action)) {
            'checkin', 'checked_in' => 'CHECKED_IN',
            'checkout', 'checked_out' => 'CHECKED_OUT',
            default => abort(404),
        };

        DB::transaction(function () use ($booking, $targetStatus) {
            $booking->update(['status' => $targetStatus]);

            if ($booking->room) {
                if ($targetStatus === 'CHECKED_IN') {
                    $booking->room->update(['status' => 'booked']);
                } elseif ($targetStatus === 'CHECKED_OUT') {
                    $booking->room->update(['status' => 'cleaning']);
                }
            }

            $actionName = $targetStatus === 'CHECKED_IN' ? 'BOOKING_CHECK_IN' : 'BOOKING_CHECK_OUT';
            $roomNum = $booking->room->room_number ?? '-';

            ActivityLog::record(
                $actionName,
                "Quick {$targetStatus} for booking {$booking->booking_code} ({$booking->guest_name}) on Room {$roomNum}",
                $booking
            );
        });

        return back()->with(
            'success',
            "បានប្តូរស្ថានភាព Booking {$booking->booking_code} ទៅ {$targetStatus} រួចរាល់។"
        );
    }

    public function cancel(Booking $booking)
    {
        $user = auth()->user();

        if ($user->role_name === 'Customer' && (int) $booking->user_id !== (int) $user->id) {
            abort(403);
        }

        $paidAmount = (float) $booking->payments()->where('status', 'PAID')->sum('amount');

        if (!in_array(strtoupper((string) $booking->status), ['INACTIVE', 'PENDING', 'CONFIRMED'], true) || $paidAmount > 0) {
            return back()->with('error', __('messages.cannot_cancel_booking'));
        }

        DB::transaction(function () use ($booking) {
            $updateData = ['status' => 'CANCELLED'];
            if (Schema::hasColumn('bookings', 'cancelled_seen_at')) {
                $updateData['cancelled_seen_at'] = null;
            }

            $booking->update($updateData);

            if ($booking->room) {
                $hasOtherActiveBooking = $booking->room->bookings()
                    ->where('id', '!=', $booking->id)
                    ->whereNotIn('status', ['CANCELLED', 'CHECKED_OUT'])
                    ->exists();

                if (!$hasOtherActiveBooking) {
                    $booking->room->update(['status' => 'available']);
                }
            }

            ActivityLog::record(
                'BOOKING_CANCELLED',
                "Cancelled booking {$booking->booking_code} for {$booking->guest_name}",
                $booking
            );
        });

        return back()->with('success', __('messages.booking_cancelled_success'));
    }

    public function destroy(Booking $booking)
    {
        $roleName = auth()->user()->role_name ?? '';
        if ($roleName !== 'Admin') {
            abort(403);
        }

        if ($booking->status !== 'CANCELLED') {
            return back()->with('error', __('messages.only_cancelled_can_delete'));
        }

        $hasPaidPayments = method_exists($booking, 'payments')
            ? $booking->payments()->where('status', 'PAID')->exists()
            : false;

        if ($hasPaidPayments) {
            return back()->with('error', __('messages.cannot_delete_paid_booking'));
        }

        $room = $booking->room;
        $bookingCode = $booking->booking_code;
        $guestName = $booking->guest_name;

        DB::transaction(function () use ($booking, $room, $bookingCode, $guestName) {
            if (method_exists($booking, 'payments')) {
                $booking->payments()->delete();
            }
            if (method_exists($booking, 'extraCharges')) {
                $booking->extraCharges()->delete();
            }

            $booking->delete();

            if ($room) {
                $hasOtherActiveBookings = $room->bookings()
                    ->whereNotIn('status', ['CANCELLED', 'CHECKED_OUT'])
                    ->exists();

                if (!$hasOtherActiveBookings && $room->status !== 'cleaning') {
                    $room->update(['status' => 'available']);
                }
            }

            ActivityLog::record(
                'BOOKING_DELETED',
                "Deleted cancelled booking {$bookingCode} for {$guestName}"
            );
        });

        return back()->with('success', __('messages.booking_deleted'));
    }

    public function receipt(Request $request, Booking $booking)
    {
        $user = $request->user();
        if ($user->role_name === 'Customer' && $booking->user_id !== $user->id) {
            abort(403);
        }

        $booking->load(['room', 'payments' => fn ($q) => $q->latest(), 'extraCharges']);

        $paidAmount = (float) $booking->payments->where('status', 'PAID')->sum('amount');
        $dueAmount = max(0, (float) $booking->total_amount - $paidAmount);
        $nights = max(1, $booking->check_in->diffInDays($booking->check_out));
        $extraTotal = (float) $booking->extraCharges->sum('amount');
        $discountTotal = (float) ($booking->discount_amount ?? $booking->payments->where('status', 'PAID')->sum('discount_amount'));
        $changeTotal = (float) $booking->payments->where('status', 'PAID')->sum('change_amount');
        $roomSubtotal = max(0, (float) $booking->total_amount + $discountTotal - $extraTotal);

        return view('bookings.receipt', compact(
            'booking',
            'paidAmount',
            'dueAmount',
            'nights',
            'extraTotal',
            'discountTotal',
            'changeTotal',
            'roomSubtotal'
        ));
    }
}