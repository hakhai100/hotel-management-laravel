@extends('layouts.hotel')

@section('title', 'User Detail - ' . $user->name)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-normal mb-0">User Detail: {{ $user->name }}</h3>
        <div class="d-flex gap-2">
            <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-secondary">Back to Users</a>
            @if(auth()->id() !== $user->id)
                <form method="POST"
                      action="{{ route('users.destroy', $user) }}"
                      onsubmit="return confirm('Delete user {{ $user->name }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger">Delete User</button>
                </form>
            @endif
        </div>
    </div>

    <div class="panel-card mb-4">
        <h6 class="panel-title">Account Information</h6>
        <div class="row g-3 small">
            <div class="col-md-3">
                <div class="text-muted">User ID</div>
                <div class="fw-semibold fs-6">#{{ $user->id }}</div>
            </div>
            <div class="col-md-3">
                <div class="text-muted">Full Name</div>
                <div class="fw-semibold fs-6">{{ $user->name }}</div>
            </div>
            <div class="col-md-3">
                <div class="text-muted">Email</div>
                <div class="fw-semibold fs-6">{{ $user->email }}</div>
            </div>
            <div class="col-md-3">
                <div class="text-muted">Role</div>
                <div class="mt-1"><span class="badge-inactive">{{ $user->role_name }}</span></div>
            </div>
        </div>
    </div>

    <div class="panel-card">
        <h6 class="panel-title">User Bookings History</h6>
        <div class="table-responsive">
            <table class="table align-middle small mb-0">
                <thead class="text-muted">
                    <tr>
                        <th>Booking ID</th>
                        <th>Room</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($user->bookings as $booking)
                        <tr>
                            <td>{{ $booking->booking_code }}</td>
                            <td>{{ $booking->room->room_number ?? '-' }} ({{ $booking->room->room_type ?? '-' }})</td>
                            <td>{{ $booking->check_in->format('Y-m-d') }}</td>
                            <td>{{ $booking->check_out->format('Y-m-d') }}</td>
                            <td>${{ number_format($booking->total_amount, 2) }}</td>
                            <td><span class="badge-inactive">{{ $booking->status }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">No bookings found for this user.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection