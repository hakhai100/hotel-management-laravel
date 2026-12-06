@extends('layouts.hotel')

@section('title', __('messages.activity_logs') . ' - HOTEL System')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h3 class="fw-normal mb-0">{{ __('messages.activity_logs') }}</h3>
        @if(Route::has('activity-logs.clear'))
            <form method="POST" action="{{ route('activity-logs.clear') }}" onsubmit="return confirm(@json(__('messages.confirm_clear_logs')));">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger px-3">
                    {{ __('messages.clear_logs') }}
                </button>
            </form>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="panel-card mb-4">
        <h6 class="panel-title">{{ __('messages.search_filter_logs') }}</h6>
        <form method="GET" action="{{ route('activity-logs.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small">{{ __('messages.search') }}</label>
                <input type="text"
                       name="search"
                       value="{{ $search ?? request('search') }}"
                       placeholder="{{ __('messages.search_logs_placeholder') }}"
                       class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label small">{{ __('messages.from_date') }}</label>
                <input type="date" name="from_date" value="{{ $fromDate ?? request('from_date') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label small">{{ __('messages.to_date') }}</label>
                <input type="date" name="to_date" value="{{ $toDate ?? request('to_date') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-success w-100">{{ __('messages.filter') }}</button>
                <a href="{{ route('activity-logs.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('messages.reset') }}</a>
            </div>
        </form>
    </div>

    <div class="panel-card">
        <h6 class="panel-title">{{ __('messages.activity_logs_list') }}</h6>
        <div class="table-responsive">
            <table class="table align-middle small mb-0">
                <thead class="text-muted">
                    <tr>
                        <th>{{ __('messages.time') }}</th>
                        <th>{{ __('messages.user') }}</th>
                        <th>{{ __('messages.action') }}</th>
                        <th>{{ __('messages.description') }}</th>
                        <th>{{ __('messages.ip_address') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="text-muted">{{ optional($log->created_at)->format('Y-m-d H:i:s') }}</td>
                            <td class="fw-semibold">{{ $log->user->name ?? ($log->user_name ?? __('messages.system')) }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $log->action ?? '-' }}</span></td>
                            <td>{{ $log->description ?? ($log->details ?? '-') }}</td>
                            <td class="text-muted">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-3">{{ __('messages.no_activity_logs') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($logs, 'links') && $logs->total() > 0)
            <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 pt-2 border-top small text-muted gap-2">
                <div>
                    {{ __('messages.showing') }} {{ $logs->firstItem() }} {{ __('messages.to') }} {{ $logs->lastItem() }}
                    {{ __('messages.of') }} {{ $logs->total() }} {{ __('messages.entries') }}
                </div>
                <div>
                    {{ $logs->links('pagination::bootstrap-5') }}
                </div>
            </div>
        @endif
    </div>
@endsection