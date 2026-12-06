@extends('layouts.hotel')

@section('title', __('messages.housekeeping_management') . ' - HOTEL System')

@section('content')
    @php
        $curr = $hotelSetting->currency_symbol ?? '$';
        $rate = ($curr === '៛') ? (float) ($hotelSetting->exchange_rate ?? 4100) : 1;
        $dec = ($curr === '៛') ? 0 : 2;
        $fmtPrice = function (float $usd) use ($curr, $rate, $dec): string {
            return $curr . number_format($usd * $rate, $dec);
        };
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h3 class="fw-normal mb-0">{{ __('messages.housekeeping_management') }}</h3>
            <div class="text-muted small">{{ __('messages.housekeeping_subtitle') }}</div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('housekeeping.index', ['status' => 'all_tasks']) }}" class="btn btn-sm btn-outline-dark px-3">
                {{ __('messages.active_tasks') }} ({{ $counts['all_tasks'] ?? 0 }})
            </a>
            <a href="{{ route('housekeeping.index', ['status' => 'ALL']) }}" class="btn btn-sm btn-outline-primary px-3">
                {{ __('messages.all_rooms') }}
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="row g-3 mb-4 small">
        <div class="col-6 col-md-3">
            <a href="{{ route('housekeeping.index', ['status' => 'cleaning']) }}" class="text-decoration-none">
                <div class="panel-card h-100 border-info-subtle">
                    <div class="text-muted">{{ __('messages.cleaning') }}</div>
                    <div class="fs-4 fw-bold text-info">{{ $counts['cleaning'] ?? 0 }}</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('housekeeping.index', ['status' => 'dirty']) }}" class="text-decoration-none">
                <div class="panel-card h-100 border-warning-subtle">
                    <div class="text-muted">{{ __('messages.dirty') }}</div>
                    <div class="fs-4 fw-bold text-warning">{{ $counts['dirty'] ?? 0 }}</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('housekeeping.index', ['status' => 'maintenance']) }}" class="text-decoration-none">
                <div class="panel-card h-100 border-danger-subtle">
                    <div class="text-muted">{{ __('messages.maintenance') }}</div>
                    <div class="fs-4 fw-bold text-danger">{{ $counts['maintenance'] ?? 0 }}</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('housekeeping.index', ['status' => 'available']) }}" class="text-decoration-none">
                <div class="panel-card h-100 border-success-subtle">
                    <div class="text-muted">{{ __('messages.available') }}</div>
                    <div class="fs-4 fw-bold text-success">{{ $counts['available'] ?? 0 }}</div>
                </div>
            </a>
        </div>
    </div>

    <div class="panel-card mb-4">
        <form method="GET" action="{{ route('housekeeping.index') }}" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label small">{{ __('messages.search_room') }}</label>
                <input type="text"
                       name="search"
                       value="{{ $search ?? '' }}"
                       placeholder="{{ __('messages.search_room_placeholder') }}"
                       class="form-control form-control-sm">
            </div>
            <div class="col-md-4">
                <label class="form-label small">{{ __('messages.status_filter') }}</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="all_tasks" @selected(($statusFilter ?? 'all_tasks') === 'all_tasks')>{{ __('messages.cleaning_dirty_maintenance') }}</option>
                    <option value="cleaning" @selected(($statusFilter ?? '') === 'cleaning')>{{ __('messages.cleaning') }}</option>
                    <option value="dirty" @selected(($statusFilter ?? '') === 'dirty')>{{ __('messages.dirty') }}</option>
                    <option value="maintenance" @selected(($statusFilter ?? '') === 'maintenance')>{{ __('messages.maintenance') }}</option>
                    <option value="available" @selected(($statusFilter ?? '') === 'available')>{{ __('messages.available') }}</option>
                    <option value="booked" @selected(($statusFilter ?? '') === 'booked')>{{ __('messages.booked') }}</option>
                    <option value="ALL" @selected(($statusFilter ?? '') === 'ALL')>{{ __('messages.all') }}</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-success w-100">{{ __('messages.filter') }}</button>
                <a href="{{ route('housekeeping.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('messages.reset') }}</a>
            </div>
        </form>
    </div>

    <div class="panel-card">
        <h6 class="panel-title">{{ __('messages.rooms_housekeeping_queue') }}</h6>
        <div class="table-responsive">
            <table class="table align-middle small mb-0">
                <thead class="text-muted">
                    <tr>
                        <th>{{ __('messages.photo') }}</th>
                        <th>{{ __('messages.room') }}</th>
                        <th>{{ __('messages.type') }}</th>
                        <th>{{ __('messages.rate') }}</th>
                        <th>{{ __('messages.status') }}</th>
                        <th class="text-end">{{ __('messages.quick_actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rooms as $room)
                        @php
                            $st = strtolower((string) ($room->status ?? 'available'));
                            $badgeClass = match ($st) {
                                'available'   => 'bg-success text-white',
                                'booked'      => 'bg-primary text-white',
                                'cleaning'    => 'bg-info text-dark',
                                'dirty'       => 'bg-warning text-dark',
                                'maintenance' => 'bg-danger text-white',
                                default       => 'bg-secondary text-white',
                            };
                            $statusText = match ($st) {
                                'available'   => __('messages.available'),
                                'booked'      => __('messages.booked'),
                                'cleaning'    => __('messages.cleaning'),
                                'dirty'       => __('messages.dirty'),
                                'maintenance' => __('messages.maintenance'),
                                default       => strtoupper($st),
                            };
                            $rTypeLower = strtolower(trim((string) ($room->room_type ?? '')));
                            $isVipRoom = str_contains($rTypeLower, 'vip')
                                || str_contains($rTypeLower, 'deluxe')
                                || str_contains($rTypeLower, 'deuxe')
                                || str_contains($rTypeLower, 'suite')
                                || (float) ($room->price_per_night ?? 0) >= 15.0;
                        @endphp
                        <tr>
                            <td>
                                <img src="{{ $room->image_url }}"
                                     alt="{{ $room->room_number }}"
                                     style="width: 68px; height: 46px; object-fit: cover; border-radius: 6px; border: 1px solid #e5e7eb;">
                            </td>
                            <td class="fw-bold">
                                {{ $room->room_number }}
                                @if($isVipRoom)
                                    <span class="badge bg-warning text-dark ms-1" style="font-size: 0.68rem;">VIP</span>
                                @endif
                            </td>
                            <td>{{ $room->room_type }}</td>
                            <td class="text-success fw-semibold">{{ $fmtPrice((float) $room->price_per_night) }}</td>
                            <td>
                                <span class="badge {{ $badgeClass }}">{{ $statusText }}</span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                    @if($st !== 'available')
                                        <form method="POST" action="{{ route('rooms.updateStatus', $room) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="available">
                                            <button type="submit" class="btn btn-sm btn-success py-0 px-2">
                                                {{ __('messages.mark_available') }}
                                            </button>
                                        </form>
                                    @endif

                                    @if($st !== 'cleaning')
                                        <form method="POST" action="{{ route('rooms.updateStatus', $room) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="cleaning">
                                            <button type="submit" class="btn btn-sm btn-outline-info py-0 px-2">
                                                {{ __('messages.cleaning_action') }}
                                            </button>
                                        </form>
                                    @endif

                                    @if($st !== 'maintenance')
                                        <form method="POST" action="{{ route('rooms.updateStatus', $room) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="maintenance">
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">
                                                {{ __('messages.maintenance_action') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                {{ __('messages.no_housekeeping_rooms') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection