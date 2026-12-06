@extends('layouts.hotel')

@section('title', __('messages.front_desk_today') . ' - HOTEL System')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h3 class="fw-normal mb-0">{{ __('messages.front_desk_today') }}</h3>
            <div class="text-muted small">{{ __('messages.operational_date') }}: <strong>{{ $today }}</strong></div>
        </div>
        <a href="{{ route('bookings.index') }}" class="btn btn-sm btn-outline-success px-3">{{ __('messages.all_bookings') }}</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row g-4 mb-4">
        {{-- Expected Check-ins --}}
        <div class="col-lg-6">
            <div class="panel-card h-100">
                <h6 class="panel-title text-primary">{{ __('messages.due_expected_checkins') }} ({{ $arrivalsToday->count() }})</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle small mb-0">
                        <thead class="text-muted">
                            <tr>
                                <th>{{ __('messages.code') }}</th>
                                <th>{{ __('messages.guest') }}</th>
                                <th>{{ __('messages.room') }}</th>
                                <th>{{ __('messages.check_in') }}</th>
                                <th class="text-end">{{ __('messages.action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($arrivalsToday as $b)
                                <tr>
                                    <td class="fw-semibold">{{ $b->booking_code }}</td>
                                    <td>{{ $b->guest_name }}</td>
                                    <td>{{ $b->room->room_number ?? '-' }}</td>
                                    <td>{{ optional($b->check_in)->format('Y-m-d') }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('bookings.quickStatus', [$b, 'checkin']) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-primary py-0 px-2">{{ __('messages.check_in') }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">{{ __('messages.no_pending_checkins_today') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Expected Check-outs --}}
        <div class="col-lg-6">
            <div class="panel-card h-100">
                <h6 class="panel-title text-dark">{{ __('messages.due_active_checkouts') }} ({{ $departuresToday->count() }})</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle small mb-0">
                        <thead class="text-muted">
                            <tr>
                                <th>{{ __('messages.code') }}</th>
                                <th>{{ __('messages.guest') }}</th>
                                <th>{{ __('messages.room') }}</th>
                                <th>{{ __('messages.check_out') }}</th>
                                <th class="text-end">{{ __('messages.action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($departuresToday as $b)
                                <tr>
                                    <td class="fw-semibold">{{ $b->booking_code }}</td>
                                    <td>{{ $b->guest_name }}</td>
                                    <td>{{ $b->room->room_number ?? '-' }}</td>
                                    <td>{{ optional($b->check_out)->format('Y-m-d') }}</td>
                                    <td class="text-end">
                                        <form method="POST"
                                              action="{{ route('bookings.quickStatus', [$b, 'checkout']) }}"
                                              class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-dark py-0 px-2">{{ __('messages.check_out') }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">{{ __('messages.no_checkouts_due_today') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Housekeeping Queue --}}
    <div class="panel-card">
        <h6 class="panel-title text-info">{{ __('messages.housekeeping_queue_cleaning_dirty') }} ({{ $housekeepingRooms->count() }})</h6>
        <div class="row g-2">
            @forelse($housekeepingRooms as $room)
                <div class="col-sm-6 col-md-4 col-lg-3">
                    <div class="border rounded-3 p-3 small d-flex justify-content-between align-items-center bg-light">
                        <div>
                            <div class="fw-bold">{{ $room->room_number }} <span class="text-muted fw-normal">({{ $room->room_type }})</span></div>
                            <span class="badge {{ $room->status === 'dirty' ? 'bg-warning text-dark' : 'bg-info text-dark' }} mt-1">
                                {{ $room->status === 'dirty' ? __('messages.dirty') : __('messages.cleaning') }}
                            </span>
                        </div>
                        <form method="POST" action="{{ route('rooms.updateStatus', $room) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="available">
                            <button type="submit" class="btn btn-sm btn-success py-1 px-2">{{ __('messages.mark_available') }}</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-muted py-3 small">{{ __('messages.all_rooms_clean_or_ready') }}</div>
            @endforelse
        </div>
    </div>
@endsection