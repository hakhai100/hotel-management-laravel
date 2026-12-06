<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('messages.receipt') }} - {{ $booking->booking_code }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23ffffff' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='12' cy='12' r='10'/%3E%3Cpath d='M2 12h20'/%3E%3Cpath d='M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z'/%3E%3C/svg%3E">
    <style>
        body {
            background-color: #f4f6f9;
            font-family: "Khmer OS Siemreap", "Noto Sans Khmer", system-ui, -apple-system, sans-serif;
            padding: 24px;
        }
        .invoice-box {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 10px;
            padding: 32px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06);
        }
        .brand-teal {
            color: #00796b;
            font-weight: 800;
            letter-spacing: 1.5px;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .invoice-box {
                box-shadow: none;
                max-width: 100%;
                padding: 10px;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
@php
    $setting = $hotelSetting ?? \App\Models\HotelSetting::current();
    $hotelName = $setting->hotel_name ?? 'HOTEL SYSTEM';
    $hotelPhone = $setting->phone ?? '';
    $hotelAddress = $setting->address ?? '';
    $checkInTime = $setting->check_in_time ?? '14:00';
    $checkOutTime = $setting->check_out_time ?? '12:00';
    $exchangeRate = (float) ($setting->exchange_rate ?? 4100);
    $isKm = app()->getLocale() === 'km';

    $fmtUsd = fn (float $usd): string => '$' . number_format($usd, 2);
    $fmtKhr = fn (float $usd): string => '៛' . number_format(round($usd * $exchangeRate), 0);
    $fmtBoth = fn (float $usd): string => $fmtUsd($usd) . ' / ' . $fmtKhr($usd);

    $rTypeLower = strtolower(trim((string) ($booking->room->room_type ?? '')));
    $rPriceUsd = (float) ($booking->room->price_per_night ?? 0);
    $isVipRoom = str_contains($rTypeLower, 'vip')
        || str_contains($rTypeLower, 'deluxe')
        || str_contains($rTypeLower, 'deuxe')
        || str_contains($rTypeLower, 'suite')
        || $rPriceUsd >= 15.0;

    $extraChargesList = $booking->extraCharges ?? collect();
    $extraTotal = $extraTotal ?? (float) $extraChargesList->sum('amount');

    $getPaymentDiscountUsd = function ($pay): float {
        $colDisc = (float) ($pay->discount_amount ?? 0);
        if ($colDisc > 0) {
            return $colDisc;
        }
        $noteStr = (string) ($pay->note ?? '');
        if (preg_match('/Discount(?:\s+[\d.]+%)?\s*:\s*\$?\s*([\d.]+)/i', $noteStr, $m)) {
            return (float) $m[1];
        }
        return 0.0;
    };

    $paidPayments = $booking->payments->where('status', 'PAID');
    $discountFromPayments = (float) $paidPayments->sum(fn ($p) => $getPaymentDiscountUsd($p));
    $discountTotal = (float) ($booking->discount_amount ?? 0);
    if ($discountTotal <= 0 && $discountFromPayments > 0) {
        $discountTotal = $discountFromPayments;
    }

    $changeTotal = (float) $paidPayments->sum(function ($p) {
        $chg = (float) ($p->change_amount ?? 0);
        if ($chg > 0) {
            return $chg;
        }
        $paid = (float) ($p->amount ?? 0);
        $recv = (float) ($p->received_amount ?? 0);
        return $recv > $paid ? round($recv - $paid, 2) : 0.0;
    });

    $roomSubtotal = $roomSubtotal ?? max(0, (float) $booking->total_amount + $discountTotal - $extraTotal);
@endphp

<div class="invoice-box">
    <div class="d-flex flex-wrap justify-content-between align-items-start border-bottom pb-3 mb-4 gap-2">
        <div>
            <div class="brand-teal fs-4">{{ strtoupper($hotelName) }}</div>
            <div class="text-muted small">
                {{ $isKm ? 'វិក្កយបត្រផ្លូវការ និងបង្កាន់ដៃទូទាត់ប្រាក់' : 'Official Booking Invoice & Payment Receipt' }}
            </div>
            @if($hotelPhone)
                <div class="text-muted small">{{ __('messages.tel') }}: {{ $hotelPhone }}</div>
            @endif
            @if($hotelAddress)
                <div class="text-muted small">{{ $hotelAddress }}</div>
            @endif
            <div class="text-muted small mt-1">
                {{ $isKm ? 'អត្រាប្តូរប្រាក់' : 'Exchange Rate' }}: <strong>$1 = {{ number_format($exchangeRate, 0) }} ៛</strong>
            </div>
        </div>
        <div class="text-md-end small">
            <div class="fw-bold fs-6">{{ $isKm ? 'លេខវិក្កយបត្រ' : 'Invoice #' }}: {{ $booking->booking_code }}</div>
            <div class="text-muted">{{ $isKm ? 'ចេញថ្ងៃទី' : 'Issued' }}: {{ now()->format('Y-m-d H:i') }}</div>
            <span class="badge bg-secondary mt-1">{{ $booking->status }}</span>
        </div>
    </div>

    <div class="row g-3 mb-4 small">
        <div class="col-md-6">
            <div class="text-uppercase text-muted fw-semibold mb-1" style="font-size: 0.72rem;">
                {{ $isKm ? 'ព័ត៌មានភ្ញៀវ' : 'Guest Information' }}
            </div>
            <div class="fw-semibold">{{ $booking->guest_name }}</div>
            <div>{{ $isKm ? 'អ៊ីមែល' : 'Email' }}: {{ $booking->guest_email }}</div>
            @if($booking->guest_phone)
                <div>{{ __('messages.phone') }}: {{ $booking->guest_phone }}</div>
            @endif
            @if($booking->aadhar_number)
                <div>{{ __('messages.id_card_number') }}: {{ $booking->aadhar_number }}</div>
            @endif
        </div>
        <div class="col-md-6 text-md-end">
            <div class="text-uppercase text-muted fw-semibold mb-1" style="font-size: 0.72rem;">
                {{ $isKm ? 'ព័ត៌មានការស្នាក់នៅ' : 'Stay Details' }}
            </div>
            <div>
                {{ __('messages.room') }}: <strong>{{ $booking->room->room_number ?? '-' }}</strong> ({{ $booking->room->room_type ?? '-' }})
                @if($isVipRoom)
                    <span class="badge bg-warning text-dark ms-1">VIP</span>
                @endif
            </div>
            <div>{{ __('messages.check_in') }}: <strong>{{ $booking->check_in->format('Y-m-d') }}</strong> <span class="text-muted">({{ $checkInTime }})</span></div>
            <div>{{ __('messages.check_out') }}: <strong>{{ $booking->check_out->format('Y-m-d') }}</strong> <span class="text-muted">({{ $checkOutTime }})</span></div>
            <div>
                {{ $isKm ? 'រយៈពេលស្នាក់នៅ' : 'Duration' }}: <strong>{{ $nights }}</strong>
                {{ $isKm ? 'យប់' : Str::plural('night', $nights) }}
            </div>
        </div>
    </div>

    <h6 class="text-uppercase text-muted fw-semibold mb-2" style="font-size: 0.72rem;">
        {{ $isKm ? 'បន្ទប់ និងចំណាយបន្ថែម' : 'Room & Extra Charges' }}
    </h6>
    <div class="table-responsive mb-4">
        <table class="table table-bordered small align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>{{ $isKm ? 'ការពិពណ៌នា' : 'Description' }}</th>
                    <th class="text-center">{{ $isKm ? 'ចំនួន / យប់' : 'Qty / Nights' }}</th>
                    <th class="text-end">{{ __('messages.rate') }}</th>
                    <th class="text-end">{{ __('messages.amount') }} (USD / KHR)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        {{ __('messages.room') }} {{ $booking->room->room_number ?? '-' }} ({{ $booking->room->room_type ?? '-' }})
                        @if($isVipRoom)
                            <span class="badge bg-warning text-dark ms-1">VIP</span>
                        @endif
                    </td>
                    <td class="text-center">{{ $nights }}</td>
                    <td class="text-end">{{ $fmtBoth((float) ($booking->room->price_per_night ?? 0)) }}</td>
                    <td class="text-end fw-semibold">{{ $fmtBoth($roomSubtotal) }}</td>
                </tr>
                @foreach($extraChargesList as $ch)
                    <tr>
                        <td>
                            <span class="badge bg-light text-dark border me-1">{{ $ch->category }}</span>
                            {{ $ch->title }}
                            @if($ch->note)
                                <span class="text-muted">({{ $ch->note }})</span>
                            @endif
                        </td>
                        <td class="text-center">{{ $ch->quantity }}</td>
                        <td class="text-end">{{ $fmtBoth((float) $ch->unit_price) }}</td>
                        <td class="text-end fw-semibold text-danger">{{ $fmtBoth((float) $ch->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="row justify-content-end mb-4">
        <div class="col-md-7 small">
            @if($extraTotal > 0)
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">{{ $isKm ? 'តម្លៃបន្ទប់សរុប' : 'Room Subtotal' }}</span>
                    <span>{{ $fmtBoth($roomSubtotal) }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">{{ __('messages.extra_charges') }}</span>
                    <span class="text-danger">{{ $fmtBoth($extraTotal) }}</span>
                </div>
            @endif
            @if($discountTotal > 0)
                <div class="d-flex justify-content-between py-1 border-bottom text-info-emphasis">
                    <span>{{ __('messages.discount') }}</span>
                    <span class="fw-semibold">-{{ $fmtBoth($discountTotal) }}</span>
                </div>
            @endif
            <div class="d-flex justify-content-between py-1 border-bottom">
                <span class="text-muted">{{ __('messages.total_amount') }}</span>
                <span class="fw-semibold">{{ $fmtBoth((float) $booking->total_amount) }}</span>
            </div>
            <div class="d-flex justify-content-between py-1 border-bottom text-success">
                <span>{{ __('messages.total_paid') }}</span>
                <span class="fw-semibold">{{ $fmtBoth((float) $paidAmount) }}</span>
            </div>
            @if($changeTotal > 0)
                <div class="d-flex justify-content-between py-1 border-bottom text-primary">
                    <span>{{ __('messages.change_returned') }} (លុយអាប់)</span>
                    <span class="fw-semibold">{{ $fmtBoth($changeTotal) }}</span>
                </div>
            @endif
            <div class="d-flex justify-content-between py-2 fs-6 {{ $dueAmount > 0 ? 'text-danger' : 'text-success' }}">
                <span class="fw-bold">{{ __('messages.remaining_due') }}</span>
                <span class="fw-bold">{{ $fmtBoth((float) $dueAmount) }}</span>
            </div>
        </div>
    </div>

    <h6 class="text-uppercase text-muted fw-semibold mb-2" style="font-size: 0.72rem;">
        {{ __('messages.payment_history') }}
    </h6>
    <div class="table-responsive mb-4">
        <table class="table table-sm table-bordered small align-middle mb-0">
            <thead class="table-light text-muted">
                <tr>
                    <th>{{ $isKm ? 'លេខបង្កាន់ដៃ' : 'Receipt Code' }}</th>
                    <th>{{ __('messages.type') }}</th>
                    <th>{{ __('messages.method') }}</th>
                    <th>{{ __('messages.status') }}</th>
                    <th>{{ __('messages.paid_at') }}</th>
                    <th>{{ __('messages.note') }}</th>
                    <th class="text-end">{{ __('messages.discount') }}</th>
                    <th class="text-end">{{ __('messages.received_short') }}</th>
                    <th class="text-end">{{ __('messages.paid') }} (USD / KHR)</th>
                    <th class="text-end">{{ __('messages.change') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($booking->payments as $pay)
                    @php
                        $pDisc = $getPaymentDiscountUsd($pay);
                        $pPaid = (float) $pay->amount;
                        $pRecv = (float) ($pay->received_amount ?? ($pPaid + max(0, (float) ($pay->change_amount ?? 0))));
                        $pChg = (float) ($pay->change_amount ?? max(0, $pRecv - $pPaid));
                    @endphp
                    <tr>
                        <td class="fw-semibold">{{ $pay->payment_code ?? ('#' . $pay->id) }}</td>
                        <td><span class="badge bg-info text-dark">{{ $pay->payment_type ?? 'Full' }}</span></td>
                        <td>{{ $pay->payment_method }}</td>
                        <td>{{ $pay->status }}</td>
                        <td>{{ optional($pay->paid_at)->format('Y-m-d H:i') ?? optional($pay->created_at)->format('Y-m-d H:i') }}</td>
                        <td>{{ $pay->note ?? '-' }}</td>
                        <td class="text-end text-info-emphasis fw-semibold">{{ $pDisc > 0 ? $fmtBoth($pDisc) : '-' }}</td>
                        <td class="text-end">{{ $fmtBoth($pRecv) }}</td>
                        <td class="text-end text-success fw-semibold">{{ $fmtBoth($pPaid) }}</td>
                        <td class="text-end text-primary fw-semibold">{{ $pChg > 0 ? $fmtBoth($pChg) : '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted py-2">
                            {{ $isKm ? 'មិនទាន់មានកំណត់ត្រាការទូទាត់នៅឡើយទេ។' : 'No payments recorded yet.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-between align-items-center pt-3 border-top no-print">
        <a href="{{ route('bookings.index') }}" class="btn btn-sm btn-outline-secondary">
            &larr; {{ $isKm ? 'ត្រឡប់ទៅការកក់' : 'Back to Bookings' }}
        </a>
        <button type="button" onclick="window.print();" class="btn btn-sm btn-success px-4">
            {{ $isKm ? 'បោះពុម្ពវិក្កយបត្រ' : 'Print Receipt' }}
        </button>
    </div>
</div>
</body>
</html>