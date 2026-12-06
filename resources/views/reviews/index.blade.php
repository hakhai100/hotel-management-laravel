@extends('layouts.hotel')

@section('title', __('messages.guest_ratings') . ' - HOTEL System')

@section('content')
    @php
        $roleName = auth()->user()->role_name ?? '';
        $isStaff = in_array($roleName, ['Admin', 'Cashier'], true);
        $unreadCount = $unreadReviews ?? (
            \Illuminate\Support\Facades\Schema::hasTable('hotel_reviews') && \Illuminate\Support\Facades\Schema::hasColumn('hotel_reviews', 'is_read')
                ? \App\Models\HotelReview::where('is_read', false)->count()
                : 0
        );
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h3 class="fw-normal mb-0">{{ __('messages.guest_ratings_reviews') }}</h3>
            <div class="text-muted small">
                {{ __('messages.average_rating') }}: <strong>{{ number_format($avgRating, 1) }} / 5.0</strong>
                ({{ $totalReviews }} {{ __('messages.total_reviews') }} &middot; <strong>{{ $unreadCount }}</strong> {{ __('messages.unread') }})
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 align-items-center">
            @if($isStaff && $unreadCount > 0 && Route::has('reviews.markAllRead'))
                <form method="POST" action="{{ route('reviews.markAllRead') }}" class="d-inline">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-sm btn-outline-primary px-3">
                        {{ __('messages.mark_all_read') }} ({{ $unreadCount }})
                    </button>
                </form>
            @endif

            <form method="GET" action="{{ route('reviews.index') }}" class="d-flex gap-2">
                <select name="stars" class="form-select form-select-sm" style="width: 150px;">
                    <option value="0">{{ __('messages.all_stars') }}</option>
                    @for($i = 5; $i >= 1; $i--)
                        <option value="{{ $i }}" @selected($starFilter === $i)>{{ $i }} {{ __('messages.stars_unit') }}</option>
                    @endfor
                </select>
                <button type="submit" class="btn btn-sm btn-success px-3">{{ __('messages.filter') }}</button>
            </form>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="panel-card">
        <div class="table-responsive">
            <table class="table table-sm align-middle small mb-0">
                <thead class="text-muted">
                    <tr>
                        <th>{{ __('messages.date') }}</th>
                        <th>{{ __('messages.customer') }}</th>
                        <th>{{ __('messages.room') }}</th>
                        <th>{{ __('messages.rating') }}</th>
                        <th>{{ __('messages.comment') }}</th>
                        @if($isStaff)
                            <th>{{ __('messages.status') }}</th>
                            <th class="text-end">{{ __('messages.action') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($reviews as $rev)
                        @php
                            $isReadRow = !empty($rev->is_read);
                        @endphp
                        <tr class="{{ !$isReadRow ? 'table-warning-subtle' : '' }}">
                            <td>{{ $rev->created_at->format('Y-m-d H:i') }}</td>
                            <td class="fw-semibold">{{ $rev->user->name ?? __('messages.guest') }}</td>
                            <td>
                                @if($rev->room)
                                    {{ $rev->room->room_number }} <span class="text-muted">({{ $rev->room->room_type }})</span>
                                @else
                                    <span class="text-muted">{{ __('messages.general_hotel') }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-warning text-dark">
                                    {{ str_repeat('★', (int) $rev->rating) }}{{ str_repeat('☆', 5 - (int) $rev->rating) }} ({{ $rev->rating }}/5)
                                </span>
                            </td>
                            <td>{{ $rev->comment ?? '-' }}</td>
                            @if($isStaff)
                                <td>
                                    @if($isReadRow)
                                        <span class="badge bg-success">{{ __('messages.read_badge') }}</span>
                                    @else
                                        <span class="badge bg-warning text-dark">{{ __('messages.unread_badge') }}</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if(Route::has('reviews.toggleRead'))
                                        <form method="POST" action="{{ route('reviews.toggleRead', $rev) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="btn btn-sm {{ $isReadRow ? 'btn-outline-secondary' : 'btn-outline-primary' }} py-0 px-2"
                                                    style="font-size: 0.72rem;">
                                                {{ $isReadRow ? __('messages.mark_unread') : __('messages.mark_read') }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isStaff ? 7 : 5 }}" class="text-center text-muted py-4">{{ __('messages.no_guest_ratings') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($reviews, 'links') && $reviews->total() > 0)
            <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 pt-2 border-top small text-muted gap-2">
                <div>
                    {{ __('messages.showing') }} {{ $reviews->firstItem() }} {{ __('messages.to') }} {{ $reviews->lastItem() }}
                    {{ __('messages.of') }} {{ $reviews->total() }} {{ __('messages.entries') }}
                </div>
                <div>
                    {{ $reviews->links('pagination::bootstrap-5') }}
                </div>
            </div>
        @endif
    </div>
@endsection