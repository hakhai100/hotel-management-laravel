@extends('layouts.hotel')

@section('title', __('messages.financial_reports') . ' - HOTEL System')

@section('content')
    @php
        $fmt = fn (float $usd, bool $withSign = false) => $hotelSetting->formatMoney($usd, $withSign);
        $periodLabels = [
            'daily' => __('messages.period_daily'),
            'weekly' => __('messages.period_weekly'),
            'monthly' => __('messages.period_monthly'),
            'yearly' => __('messages.period_yearly'),
        ];
        $currentPeriodLabel = $periodLabels[$period] ?? ucfirst((string) $period);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h3 class="fw-normal mb-1">{{ __('messages.financial_reports') }}</h3>
            <div class="text-muted small">
                {{ __('messages.range') }}: <strong>{{ $fromDate }}</strong> {{ __('messages.to') }} <strong>{{ $toDate }}</strong> &middot;
                {{ __('messages.group_by') }}: <strong class="text-uppercase">{{ $currentPeriodLabel }}</strong>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('reports.index', array_merge(request()->query(), ['export' => 'excel'])) }}"
               class="btn btn-sm btn-success px-3">
                {{ __('messages.export_excel_csv') }}
            </a>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-dark px-3">
                {{ __('messages.export_print_pdf') }}
            </button>
        </div>
    </div>

    <div class="panel-card mb-4">
        <form method="GET" action="{{ route('reports.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">{{ __('messages.period') }}</label>
                <select name="period" class="form-select form-select-sm">
                    @foreach($periodLabels as $pVal => $pLbl)
                        <option value="{{ $pVal }}" @selected($period === $pVal)>{{ $pLbl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">{{ __('messages.from_date') }}</label>
                <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">{{ __('messages.to_date') }}</label>
                <input type="date" name="to_date" value="{{ $toDate }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-success w-100">{{ __('messages.apply_filter') }}</button>
                <a href="{{ route('reports.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('messages.reset') }}</a>
            </div>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card card-success h-100">
                <div class="stat-number text-success">{{ $fmt($totalIncome) }}</div>
                <div class="stat-label">{{ __('messages.total_income') }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card card-danger h-100">
                <div class="stat-number text-danger">{{ $fmt($totalExpense) }}</div>
                <div class="stat-label">{{ __('messages.total_expense') }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card card-teal-soft h-100">
                <div class="stat-number {{ $totalNet >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ $fmt($totalNet, true) }}
                </div>
                <div class="stat-label">{{ $totalNet >= 0 ? __('messages.net_profit') : __('messages.net_loss') }}</div>
            </div>
        </div>
    </div>

    <div class="panel-card mb-4">
        <h6 class="panel-title">{{ __('messages.period_summary', ['period' => $currentPeriodLabel]) }}</h6>
        <div class="table-responsive">
            <table class="table table-bordered align-middle small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('messages.period') }}</th>
                        <th class="text-center">{{ __('messages.transactions') }}</th>
                        <th class="text-end">{{ __('messages.income') }}</th>
                        <th class="text-end">{{ __('messages.expense') }}</th>
                        <th class="text-end">{{ __('messages.net_profit') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td class="fw-semibold">{{ $row['period_label'] }}</td>
                            <td class="text-center">{{ $row['tx_count'] }}</td>
                            <td class="text-end text-success fw-semibold">{{ $fmt($row['income']) }}</td>
                            <td class="text-end text-danger fw-semibold">{{ $fmt($row['expense']) }}</td>
                            <td class="text-end fw-bold {{ $row['net'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $fmt($row['net'], true) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-3">{{ __('messages.no_records_date_range') }}</td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($rows) > 0)
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td>{{ __('messages.total_upper') }}</td>
                            <td class="text-center">{{ $payments->count() + $expenses->count() }}</td>
                            <td class="text-end text-success">{{ $fmt($totalIncome) }}</td>
                            <td class="text-end text-danger">{{ $fmt($totalExpense) }}</td>
                            <td class="text-end {{ $totalNet >= 0 ? 'text-success' : 'text-danger' }}">{{ $fmt($totalNet, true) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="panel-card h-100">
                <h6 class="panel-title text-success">{{ __('messages.income_details_paid') }}</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle small mb-0">
                        <thead class="text-muted">
                            <tr>
                                <th>{{ __('messages.date') }}</th>
                                <th>{{ __('messages.code_booking') }}</th>
                                <th>{{ __('messages.method') }}</th>
                                <th class="text-end">{{ __('messages.amount') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($payments as $pay)
                                <tr>
                                    <td>{{ optional($pay->paid_at ?? $pay->created_at)->format('Y-m-d H:i') }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $pay->payment_code ?? ('#' . $pay->id) }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            {{ $pay->booking->booking_code ?? '-' }} &middot; {{ $pay->booking->guest_name ?? '' }}
                                        </div>
                                    </td>
                                    <td>{{ $pay->payment_method }}</td>
                                    <td class="text-end text-success fw-semibold">{{ $fmt((float) $pay->amount) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">{{ __('messages.no_income_records') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="panel-card h-100">
                <h6 class="panel-title text-danger">{{ __('messages.expense_details') }}</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle small mb-0">
                        <thead class="text-muted">
                            <tr>
                                <th>{{ __('messages.date') }}</th>
                                <th>{{ __('messages.description') }}</th>
                                <th class="text-end">{{ __('messages.amount') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($expenses as $exp)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($exp->expense_date ?? $exp->created_at)->format('Y-m-d') }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $exp->title ?? $exp->name ?? $exp->category ?? __('messages.expense') }}</div>
                                        @if(!empty($exp->note))
                                            <div class="text-muted" style="font-size: 0.72rem;">{{ $exp->note }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end text-danger fw-semibold">{{ $fmt((float) $exp->amount) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-3">{{ __('messages.no_expense_records') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection