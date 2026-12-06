@extends('layouts.hotel')

@section('title', __('messages.expenses') . ' - HOTEL System')

@section('content')
    @php
        $curr = $hotelSetting->currency_symbol ?? '$';
        $rate = ($curr === '៛') ? (float) ($hotelSetting->exchange_rate ?? 4100) : 1;
        $dec = ($curr === '៛') ? 0 : 2;
        $fmtPrice = function (float $usd) use ($curr, $rate, $dec): string {
            return $curr . number_format($usd * $rate, $dec);
        };
        $expenseCategories = [
            'Maintenance' => __('messages.cat_maintenance'),
            'Utilities' => __('messages.cat_utilities'),
            'Staff' => __('messages.cat_staff'),
            'Supplies' => __('messages.cat_supplies'),
        ];
        $filterCategories = array_merge(['ALL' => __('messages.all_categories')], $expenseCategories);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h3 class="fw-normal mb-0">{{ __('messages.expenses_loss_tracking') }}</h3>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="fw-semibold text-danger me-1">{{ __('messages.total_expenses') }}: {{ $fmtPrice((float) $totalExpenses) }}</span>
            <a href="{{ route('expenses.index', array_merge(request()->query(), ['export' => 'csv'])) }}"
               class="btn btn-sm btn-outline-primary px-3">
                {{ __('messages.export_csv') }}
            </a>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-dark px-3">
                {{ __('messages.print') }}
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="panel-card mb-4">
        <h6 class="panel-title">{{ __('messages.add_expense') }}</h6>
        <form method="POST" action="{{ route('expenses.store') }}" class="row g-3">
            @csrf
            <div class="col-md-4">
                <input type="text" name="title" value="{{ old('title') }}" placeholder="{{ __('messages.expense_title_placeholder') }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <select name="category" class="form-select">
                    @foreach($expenseCategories as $val => $label)
                        <option value="{{ $val }}" @selected(old('category') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" placeholder="{{ __('messages.amount_usd_placeholder') }}" class="form-control" required>
            </div>
            <div class="col-md-2">
                <input type="date" name="expense_date" value="{{ old('expense_date', now()->toDateString()) }}" class="form-control" required>
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-danger w-100">{{ __('messages.add') }}</button>
            </div>
        </form>
    </div>

    <div class="panel-card mb-4">
        <h6 class="panel-title">{{ __('messages.search_filter_expenses') }}</h6>
        <form method="GET" action="{{ route('expenses.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small">{{ __('messages.search') }}</label>
                <input type="text"
                       name="search"
                       value="{{ $search ?? '' }}"
                       placeholder="{{ __('messages.search_expense_placeholder') }}"
                       class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small">{{ __('messages.category') }}</label>
                <select name="category" class="form-select form-select-sm">
                    @foreach($filterCategories as $val => $label)
                        <option value="{{ $val }}" @selected(($category ?? 'ALL') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">{{ __('messages.from_date') }}</label>
                <input type="date" name="from_date" value="{{ $fromDate ?? '' }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small">{{ __('messages.to_date') }}</label>
                <input type="date" name="to_date" value="{{ $toDate ?? '' }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-success px-3">{{ __('messages.filter') }}</button>
                <a href="{{ route('expenses.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('messages.reset') }}</a>
            </div>
        </form>
    </div>

    <div class="panel-card">
        <h6 class="panel-title">{{ __('messages.expenses_list') }}</h6>
        <div class="table-responsive">
            <table class="table align-middle small mb-0">
                <thead class="text-muted">
                    <tr>
                        <th>{{ __('messages.date') }}</th>
                        <th>{{ __('messages.title') }}</th>
                        <th>{{ __('messages.category') }}</th>
                        <th>{{ __('messages.recorded_by') }}</th>
                        <th>{{ __('messages.amount') }}</th>
                        <th class="text-end">{{ __('messages.action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expenses as $expense)
                        <tr>
                            <td>{{ $expense->expense_date->format('Y-m-d') }}</td>
                            <td class="fw-semibold">{{ $expense->title }}</td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    {{ $expenseCategories[$expense->category] ?? $expense->category }}
                                </span>
                            </td>
                            <td class="text-muted">{{ $expense->creator->name ?? '-' }}</td>
                            <td class="text-danger fw-semibold">{{ $fmtPrice((float) $expense->amount) }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('expenses.destroy', $expense) }}" onsubmit="return confirm(@json(__('messages.confirm_delete_expense')));">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('messages.delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">{{ __('messages.no_expenses_recorded') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection