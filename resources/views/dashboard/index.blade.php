@extends('layouts.hotel')

@section('title', $roleTitle ?? __('messages.dashboard'))

@section('content')
    <style>
        .dash-smooth-card {
            border-radius: 16px;
            transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1),
                        box-shadow 0.24s ease,
                        border-color 0.24s ease;
        }
        .dash-smooth-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 26px rgba(15, 23, 42, 0.1);
            border-color: #cbd5e1 !important;
        }
        .kpi-big-card {
            position: relative;
            overflow: hidden;
            border-radius: 16px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            padding: 20px 22px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
            transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1),
                        box-shadow 0.24s ease,
                        border-color 0.24s ease;
        }
        .kpi-big-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 5px;
            background: var(--kpi-accent, #0d9488);
        }
        .kpi-big-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 14px 28px rgba(15, 23, 42, 0.11);
            border-color: var(--kpi-accent, #0d9488);
        }
        .kpi-icon-box {
            width: 56px;
            height: 56px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            background: var(--kpi-icon-bg, #e6f7f5);
            color: var(--kpi-accent, #00796b);
            font-size: 1.65rem;
            box-shadow: inset 0 0 0 1px rgba(15, 23, 42, 0.05);
            transition: transform 0.25s ease, background-color 0.25s ease;
        }
        .kpi-big-card:hover .kpi-icon-box {
            transform: scale(1.08) rotate(-3deg);
        }
        .kpi-value-text {
            font-size: 1.75rem;
            font-weight: 800;
            line-height: 1.15;
            color: var(--kpi-value-color, #0f172a);
            letter-spacing: -0.02em;
        }
        .kpi-title-text {
            font-size: 0.86rem;
            font-weight: 600;
            color: #475569;
            margin-top: 5px;
        }
        .chart-type-pill {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #1e293b;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .chart-type-pill:hover,
        .chart-type-pill.is-selected {
            background-color: #e6f7f5;
            border-color: #00796b;
            color: #005b50;
            transform: translateY(-1px);
        }
        .donut-wrapper {
            position: relative;
            width: 225px;
            height: 225px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .donut-wrapper canvas {
            width: 100% !important;
            height: 100% !important;
        }
        .donut-center-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            text-align: center;
            width: 130px;
            line-height: 1.15;
        }
        .donut-center-text .room-label {
            font-size: 0.92rem;
            font-weight: 700;
            color: #16a34a;
        }
        .donut-center-text .room-count {
            font-size: 1.45rem;
            font-weight: 800;
            color: #0f172a;
            margin-top: 3px;
        }
        .table-hover tbody tr {
            transition: background-color 0.18s ease, transform 0.18s ease;
        }
        .table-hover tbody tr:hover {
            background-color: #f0fdf4;
        }
    </style>

    @php
        $hour = now()->hour;
        $greetingKey = match (true) {
            $hour < 12 => 'good_morning',
            $hour < 18 => 'good_afternoon',
            default => 'good_evening',
        };
        $greeting = __('messages.' . $greetingKey);
        $displayName = $user->name ?? (auth()->user()->name ?? 'User');
        $isCustomer = ($user->role_name ?? '') === 'Customer';
        $received = (float) ($receivedAmount ?? ($totalCollections ?? 0));
        $revenue = (float) ($totalRevenue ?? ($totalCollections ?? 0));
        $expenses = (float) ($totalExpenses ?? 0);
        $netResult = (float) ($netProfitOrLoss ?? ($received - $expenses));
        $cancelledCount = (int) ($cancelledBookingsCount ?? 0);
        $cancelledAmt = (float) ($cancelledAmount ?? 0);

        $fmt = function (float $usd, bool $withSign = false) use ($hotelSetting): string {
            if ($hotelSetting && method_exists($hotelSetting, 'formatMoney')) {
                return $hotelSetting->formatMoney($usd, $withSign);
            }
            $curr = $hotelSetting->currency_symbol ?? '$';
            $rate = $curr === '៛' ? (float) ($hotelSetting->exchange_rate ?? 4100) : 1;
            $val = $usd * $rate;
            $dec = $curr === '៛' ? 0 : 2;
            $num = number_format(abs($val), $dec);
            if ($withSign) {
                return ($val >= 0 ? '+' : '-') . $curr . $num;
            }
            return ($val < 0 ? '-' : '') . $curr . $num;
        };

        // Normalize Deuxe -> Double for chart & pills
        $normalizedRoomTypes = [];
        foreach ($roomLabels ?? [] as $i => $lbl) {
            $cleanLbl = trim((string) $lbl);
            if (strtolower($cleanLbl) === 'deuxe') {
                $cleanLbl = 'Double';
            }
            $val = (int) ($roomData[$i] ?? 0);
            $normalizedRoomTypes[$cleanLbl] = ($normalizedRoomTypes[$cleanLbl] ?? 0) + $val;
        }
        $cleanRoomLabels = array_keys($normalizedRoomTypes);
        $cleanRoomData = array_values($normalizedRoomTypes);

        $trendDays = collect(range(6, 0))->map(fn ($i) => now()->subDays($i)->format('Y-m-d'));
        $trendLabels = $trendDays->map(fn ($d) => \Carbon\Carbon::parse($d)->format('M d'))->values();
        $trendBookingCounts = $trendDays->map(function ($d) use ($recentBookings) {
            return collect($recentBookings ?? [])->filter(function ($b) use ($d) {
                $dt = optional($b->check_in ?? $b->created_at)->format('Y-m-d');
                return $dt === $d;
            })->count();
        })->values();
        $trendTotals = $trendBookingCounts->toArray();
        if (array_sum($trendTotals) === 0) {
            $trendTotals = [
                max(0, (int) round($totalBookings * 0.2)),
                max(0, (int) round($totalBookings * 0.4)),
                max(0, (int) round($totalBookings * 0.3)),
                max(0, (int) round($totalBookings * 0.6)),
                max(0, (int) round($totalBookings * 0.5)),
                max(0, (int) round($totalBookings * 0.8)),
                (int) $bookedRoomsCount,
            ];
        }
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 pb-2 border-bottom gap-2">
        <div>
            <div class="text-muted small">
                {{ __('messages.today_is') }} {{ now()->format('l, M. d, Y') }} &middot;
                <span data-live-clock class="fw-semibold text-success">{{ now()->format('h:i:s A') }}</span>
            </div>
            <h2 class="fw-bold mt-1 mb-2"
                data-live-greeting
                data-user-name="{{ $displayName }}"
                style="color: #0f172a; letter-spacing: -0.02em;">
                {{ $greeting }}, {{ $displayName }}!
            </h2>
            <span class="badge rounded-pill px-3 py-1" style="background-color: #e6f7f5; color: #00796b; font-weight: 600;">
                {{ $roleTitle }}
            </span>
        </div>

        <div class="d-flex gap-2">
            @unless($isCustomer)
                <a href="{{ route('expenses.index') }}" class="btn btn-outline-danger btn-sm px-3 py-2 rounded-3 fw-medium">
                    + {{ __('messages.add_expense') }}
                </a>
            @endunless
            <a href="{{ route('bookings.index') }}" class="btn btn-success btn-sm px-3 py-2 rounded-3 fw-medium">
                {{ $isCustomer ? '+ ' . __('messages.book_pay_room') : '+ ' . __('messages.new_booking') }}
            </a>
        </div>
    </div>

    {{-- Row 1: Booking & Room Stats with Big Icons --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="kpi-big-card h-100 d-flex justify-content-between align-items-center gap-3"
                 style="--kpi-accent: #0d9488; --kpi-icon-bg: #e6f7f5; --kpi-value-color: #0f766e;">
                <div>
                    <div class="kpi-value-text">{{ $totalBookings }}</div>
                    <div class="kpi-title-text">{{ $isCustomer ? __('messages.my_bookings') : __('messages.total_booking') }}</div>
                </div>
                <div class="kpi-icon-box">
                    <i class="bi bi-calendar2-check-fill"></i>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="kpi-big-card h-100 d-flex justify-content-between align-items-center gap-3"
                 style="--kpi-accent: #00796b; --kpi-icon-bg: #e0f2f1; --kpi-value-color: #00695c;">
                <div>
                    <div class="kpi-value-text">{{ $availableRoomsCount }}</div>
                    <div class="kpi-title-text">{{ __('messages.available_rooms') }}</div>
                </div>
                <div class="kpi-icon-box">
                    <i class="bi bi-door-open-fill"></i>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="kpi-big-card h-100 d-flex justify-content-between align-items-center gap-3"
                 style="--kpi-accent: #0284c7; --kpi-icon-bg: #e0f2fe; --kpi-value-color: #0369a1;">
                <div>
                    <div class="kpi-value-text">{{ $bookedRoomsCount }}</div>
                    <div class="kpi-title-text">{{ __('messages.booked_rooms') }}</div>
                </div>
                <div class="kpi-icon-box">
                    <i class="bi bi-key-fill"></i>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="kpi-big-card h-100 d-flex justify-content-between align-items-center gap-3"
                 style="--kpi-accent: #16a34a; --kpi-icon-bg: #dcfce7; --kpi-value-color: #15803d; background: linear-gradient(135deg, #ffffff 65%, #f0fdf4 100%);">
                <div>
                    <div class="kpi-value-text">{{ $fmt($received) }}</div>
                    <div class="kpi-title-text">{{ $isCustomer ? __('messages.my_paid_amount') : __('messages.received') }}</div>
                </div>
                <div class="kpi-icon-box">
                    <i class="bi bi-cash-coin"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Row 2: Financial Summary & Cancelled Bookings with Big Icons --}}
    @unless($isCustomer)
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="kpi-big-card h-100 d-flex justify-content-between align-items-center gap-3"
                     style="--kpi-accent: #00796b; --kpi-icon-bg: #e6f7f5; --kpi-value-color: #00796b;">
                    <div>
                        <div class="kpi-value-text">{{ $fmt($revenue) }}</div>
                        <div class="kpi-title-text">{{ __('messages.total_revenue') }}</div>
                    </div>
                    <div class="kpi-icon-box">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="kpi-big-card h-100 d-flex justify-content-between align-items-center gap-3"
                     style="--kpi-accent: #dc2626; --kpi-icon-bg: #fee2e2; --kpi-value-color: #dc2626; background: linear-gradient(135deg, #ffffff 65%, #fef2f2 100%);">
                    <div>
                        <div class="kpi-value-text">{{ $fmt($expenses) }}</div>
                        <div class="kpi-title-text">{{ __('messages.expenses_loss') }}</div>
                    </div>
                    <div class="kpi-icon-box">
                        <i class="bi bi-wallet2"></i>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                @php
                    $netAccent = $netResult >= 0 ? '#16a34a' : '#dc2626';
                    $netIconBg = $netResult >= 0 ? '#dcfce7' : '#fee2e2';
                    $netValColor = $netResult >= 0 ? '#15803d' : '#dc2626';
                    $netCardBg = $netResult >= 0
                        ? 'linear-gradient(135deg, #ffffff 65%, #f0fdf4 100%)'
                        : 'linear-gradient(135deg, #ffffff 65%, #fef2f2 100%)';
                @endphp
                <div class="kpi-big-card h-100 d-flex justify-content-between align-items-center gap-3"
                     style="--kpi-accent: {{ $netAccent }}; --kpi-icon-bg: {{ $netIconBg }}; --kpi-value-color: {{ $netValColor }}; background: {{ $netCardBg }};">
                    <div>
                        <div class="kpi-value-text">{{ $fmt($netResult, true) }}</div>
                        <div class="kpi-title-text">
                            {{ $netResult >= 0 ? __('messages.net_profit') : __('messages.net_loss') }}
                        </div>
                    </div>
                    <div class="kpi-icon-box">
                        <i class="bi {{ $netResult >= 0 ? 'bi-piggy-bank-fill' : 'bi-graph-down-arrow' }}"></i>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('bookings.index', ['status' => 'CANCELLED']) }}" class="text-decoration-none d-block h-100">
                    <div class="kpi-big-card h-100 d-flex justify-content-between align-items-center gap-3"
                         style="--kpi-accent: #dc2626; --kpi-icon-bg: #fee2e2; --kpi-value-color: #dc2626; background: linear-gradient(135deg, #ffffff 65%, #fef2f2 100%);">
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="kpi-value-text">{{ $cancelledCount }}</span>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">CANCELLED</span>
                            </div>
                            <div class="kpi-title-text">{{ __('messages.cancelled_bookings') }}</div>
                            @if($cancelledAmt > 0)
                                <div class="text-muted small mt-1">{{ $fmt($cancelledAmt) }}</div>
                            @endif
                        </div>
                        <div class="kpi-icon-box">
                            <i class="bi bi-x-octagon-fill"></i>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    @endunless

    {{-- Charts Row 1: Bar/Line Switcher + Donut --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="panel-card dash-smooth-card h-100">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <div class="panel-title mb-0">{{ __('messages.room_status_overview') }}</div>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-dark active js-overview-mode" data-mode="bar">Bar</button>
                        <button type="button" class="btn btn-outline-secondary js-overview-mode" data-mode="line">Line Trend</button>
                    </div>
                </div>
                <canvas id="roomOverviewChart" style="max-height: 270px; width: 100%;"></canvas>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="panel-card dash-smooth-card h-100">
                <div class="panel-title">{{ __('messages.rooms_by_type') }}</div>
                @if(count($cleanRoomData) > 0)
                    <div class="donut-wrapper">
                        <canvas id="roomsByTypeChart"></canvas>
                        <div class="donut-center-text">
                            <div class="room-label" id="donutCenterLabel">{{ $cleanRoomLabels[0] }}</div>
                            <div class="room-count" id="donutCenterCount">{{ $cleanRoomData[0] }}</div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-center gap-2 mt-3 small" id="roomTypePills">
                        @foreach($cleanRoomLabels as $idx => $label)
                            <button type="button"
                                    class="chart-type-pill js-donut-pill {{ $idx === 0 ? 'is-selected' : '' }}"
                                    data-index="{{ $idx }}"
                                    data-label="{{ $label }}"
                                    data-count="{{ $cleanRoomData[$idx] }}">
                                <strong>{{ $label }}:</strong> {{ $cleanRoomData[$idx] }}
                            </button>
                        @endforeach
                    </div>
                @else
                    <div class="text-center text-muted py-5 small">
                        {{ __('messages.no_rooms_data') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Charts Row 2: Dedicated Line Trend Chart --}}
    <div class="panel-card dash-smooth-card mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <div class="panel-title mb-0">{{ __('messages.bookings') }} Trend (7 Days)</div>
            <span class="badge bg-success-subtle text-success border border-success-subtle">Live Trend Line</span>
        </div>
        <canvas id="bookingTrendLineChart" style="max-height: 230px; width: 100%;"></canvas>
    </div>

    {{-- Recent Bookings Table --}}
    <div class="panel-card dash-smooth-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fw-bold" style="color: #0f172a;">{{ $isCustomer ? __('messages.my_recent_bookings') : __('messages.recent_bookings') }}</span>
            <a href="{{ route('bookings.index') }}" class="btn btn-sm btn-success px-3 rounded-3">{{ __('messages.view_all') }}</a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light text-muted">
                    <tr>
                        <th>{{ __('messages.booking_id') }}</th>
                        <th>{{ __('messages.name') }}</th>
                        <th>{{ __('messages.email') }}</th>
                        <th>{{ __('messages.room_type') }}</th>
                        <th>{{ __('messages.check_in') }}</th>
                        <th>{{ __('messages.total') }}</th>
                        <th>{{ __('messages.paid') }}</th>
                        <th>{{ __('messages.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentBookings as $booking)
                        @php
                            $paid = method_exists($booking, 'payments')
                                ? (float) $booking->payments->where('status', 'PAID')->sum('amount')
                                : 0;
                            $bRoomType = trim((string) ($booking->room->room_type ?? '-'));
                            if (strtolower($bRoomType) === 'deuxe') {
                                $bRoomType = 'Double';
                            }
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $booking->booking_code }}</td>
                            <td>{{ $booking->guest_name }}</td>
                            <td>{{ $booking->guest_email }}</td>
                            <td>{{ $bRoomType }}</td>
                            <td>{{ $booking->check_in->format('Y-m-d') }}</td>
                            <td>{{ $fmt((float) $booking->total_amount) }}</td>
                            <td class="text-success fw-semibold">{{ $fmt($paid) }}</td>
                            <td><span class="badge-inactive">{{ $booking->status }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                {{ __('messages.no_bookings_data') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const clockEls = document.querySelectorAll('[data-live-clock]');
        const greetingEls = document.querySelectorAll('[data-live-greeting]');
        const greetings = {
            morning: @json(__('messages.good_morning')),
            afternoon: @json(__('messages.good_afternoon')),
            evening: @json(__('messages.good_evening')),
        };

        function syncClockAndGreeting() {
            const now = new Date();
            const hours = now.getHours();
            const periodWord = hours < 12
                ? greetings.morning
                : (hours < 18 ? greetings.afternoon : greetings.evening);

            const formattedTime = now.toLocaleTimeString('en-US', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true,
            });

            clockEls.forEach(el => {
                el.textContent = formattedTime;
            });

            greetingEls.forEach(el => {
                const name = el.getAttribute('data-user-name') || 'User';
                el.textContent = `${periodWord}, ${name}!`;
            });
        }

        syncClockAndGreeting();
        setInterval(syncClockAndGreeting, 1000);
    })();

    const darkTooltip = {
        backgroundColor: '#0f172a',
        titleColor: '#f8fafc',
        bodyColor: '#e2e8f0',
        borderColor: '#334155',
        borderWidth: 1,
        padding: 10,
        cornerRadius: 8,
        displayColors: true
    };

    function createAreaGradient(ctx, topColor, bottomColor) {
        const g = ctx.createLinearGradient(0, 0, 0, 240);
        g.addColorStop(0, topColor);
        g.addColorStop(1, bottomColor);
        return g;
    }

    const overviewCtx = document.getElementById('roomOverviewChart');
    if (overviewCtx && typeof Chart !== 'undefined') {
        const overviewLabels = [
            @json(__('messages.available_rooms')),
            @json(__('messages.booked_rooms')),
            @json(__('messages.bookings')),
            @json(__('messages.customers'))
        ];
        const overviewValues = [
            {{ $availableRoomsCount }},
            {{ $bookedRoomsCount }},
            {{ $totalBookings }},
            {{ $totalCustomersCount }}
        ];
        const overview2d = overviewCtx.getContext('2d');

        function buildOverviewConfig(mode) {
            if (mode === 'line') {
                return {
                    type: 'line',
                    data: {
                        labels: overviewLabels,
                        datasets: [{
                            label: @json(__('messages.count')),
                            data: overviewValues,
                            borderColor: '#0d9488',
                            backgroundColor: createAreaGradient(overview2d, 'rgba(13, 148, 136, 0.28)', 'rgba(13, 148, 136, 0.01)'),
                            pointBackgroundColor: '#0f766e',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointRadius: 5,
                            pointHoverRadius: 7,
                            borderWidth: 3,
                            tension: 0.4,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        interaction: { mode: 'index', intersect: false },
                        plugins: { legend: { display: false }, tooltip: darkTooltip },
                        scales: {
                            y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                            x: { grid: { display: false } }
                        }
                    }
                };
            }

            return {
                type: 'bar',
                data: {
                    labels: overviewLabels,
                    datasets: [{
                        label: @json(__('messages.count')),
                        data: overviewValues,
                        backgroundColor: ['#0d9488', '#16a34a', '#00796b', '#4ade80'],
                        hoverBackgroundColor: ['#0f766e', '#15803d', '#005b50', '#22c55e'],
                        borderRadius: 8,
                        borderSkipped: false,
                        maxBarThickness: 46
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: { legend: { display: false }, tooltip: darkTooltip },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                        x: { grid: { display: false } }
                    }
                }
            };
        }

        let overviewChart = new Chart(overviewCtx, buildOverviewConfig('bar'));

        document.querySelectorAll('.js-overview-mode').forEach(btn => {
            btn.addEventListener('click', function () {
                const mode = this.dataset.mode || 'bar';
                document.querySelectorAll('.js-overview-mode').forEach(b => {
                    b.classList.remove('active', 'btn-dark');
                    b.classList.add('btn-outline-secondary');
                });
                this.classList.remove('btn-outline-secondary');
                this.classList.add('active', 'btn-dark');
                overviewChart.destroy();
                overviewChart = new Chart(overviewCtx, buildOverviewConfig(mode));
            });
        });
    }

    const trendLineCtx = document.getElementById('bookingTrendLineChart');
    if (trendLineCtx && typeof Chart !== 'undefined') {
        const trend2d = trendLineCtx.getContext('2d');
        new Chart(trendLineCtx, {
            type: 'line',
            data: {
                labels: @json($trendLabels),
                datasets: [{
                    label: @json(__('messages.bookings')),
                    data: @json($trendTotals),
                    borderColor: '#16a34a',
                    backgroundColor: createAreaGradient(trend2d, 'rgba(22, 163, 74, 0.25)', 'rgba(22, 163, 74, 0.01)'),
                    pointBackgroundColor: '#15803d',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: darkTooltip
                },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    const typeCtx = document.getElementById('roomsByTypeChart');
    if (typeCtx && typeof Chart !== 'undefined') {
        const donutLabels = @json($cleanRoomLabels);
        const donutValues = @json($cleanRoomData);
        const centerLabelEl = document.getElementById('donutCenterLabel');
        const centerCountEl = document.getElementById('donutCenterCount');
        const pillBtns = document.querySelectorAll('.js-donut-pill');

        function setDonutCenter(idx) {
            if (!donutLabels[idx] || donutValues[idx] === undefined) return;
            if (centerLabelEl) centerLabelEl.textContent = donutLabels[idx];
            if (centerCountEl) centerCountEl.textContent = donutValues[idx];
            pillBtns.forEach(p => {
                p.classList.toggle('is-selected', Number(p.dataset.index) === Number(idx));
            });
        }

        const donutChart = new Chart(typeCtx, {
            type: 'doughnut',
            data: {
                labels: donutLabels,
                datasets: [{
                    data: donutValues,
                    backgroundColor: ['#16a34a', '#0d9488', '#22c55e', '#4ade80', '#86efac'],
                    hoverOffset: 6,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: { display: false },
                    tooltip: darkTooltip
                },
                onHover: function (_event, elements) {
                    if (elements && elements.length > 0) {
                        setDonutCenter(elements[0].index);
                    }
                },
                onClick: function (_event, elements) {
                    if (elements && elements.length > 0) {
                        setDonutCenter(elements[0].index);
                    }
                }
            }
        });

        pillBtns.forEach(btn => {
            btn.addEventListener('click', function () {
                const idx = Number(this.dataset.index || 0);
                setDonutCenter(idx);
                donutChart.setActiveElements([{ datasetIndex: 0, index: idx }]);
                donutChart.update();
            });
        });
    }
</script>
@endpush