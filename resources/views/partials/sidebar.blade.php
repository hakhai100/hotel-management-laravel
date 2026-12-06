@php
    $authUser = auth()->user();
    $role = $authUser->role_name ?? null;
    $dashboardRoute = match ($role) {
        'Admin' => route('admin.dashboard'),
        'Cashier' => route('cashier.dashboard'),
        'Customer' => route('customer.dashboard'),
        default => '#',
    };
    $brandName = $hotelSetting->hotel_name ?? null;
    $contactUrl = Route::has('hotel.contact') ? route('hotel.contact') : url('/contact');

    $pendingBookingsCount = 0;
    $cleaningRoomsCount = 0;
    $reviewsCount = 0;
    $unreadMessagesCount = 0;

    if (in_array($role, ['Admin', 'Cashier'], true)) {
        $pendingBookingsCount = \App\Models\Booking::where('status', 'INACTIVE')->count();
        $cleaningRoomsCount = \App\Models\Room::whereIn('status', ['cleaning', 'dirty'])->count();
        if (\Illuminate\Support\Facades\Schema::hasTable('hotel_reviews')) {
            if (\Illuminate\Support\Facades\Schema::hasColumn('hotel_reviews', 'is_read')) {
                $reviewsCount = \App\Models\HotelReview::where('is_read', false)->count();
            } else {
                $reviewsCount = \App\Models\HotelReview::count();
            }
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('contact_messages')) {
            $unreadMessagesCount = \App\Models\ContactMessage::where('status', 'UNREAD')->count();
        }
    } elseif ($role === 'Customer' && $authUser && \Illuminate\Support\Facades\Schema::hasTable('contact_messages') && \Illuminate\Support\Facades\Schema::hasColumn('contact_messages', 'customer_seen')) {
        $unreadMessagesCount = \App\Models\ContactMessage::where('user_id', $authUser->id)
            ->whereNotNull('admin_reply')
            ->where('customer_seen', false)
            ->count();
    }
@endphp

<aside class="sidebar">
    <div class="mb-4 px-1">
        <a href="{{ $dashboardRoute }}" class="brand-title text-decoration-none d-block" title="{{ __('messages.dashboard') }}">
            <i class="bi bi-buildings me-1"></i>HOTEL
        </a>
        @if ($brandName)
            <div class="text-muted text-truncate mt-1" style="font-size: 0.76rem; font-weight: 600;">
                {{ $brandName }}
            </div>
        @endif
    </div>

    <a href="{{ $dashboardRoute }}" class="nav-link-custom {{ request()->routeIs('*.dashboard') ? 'active' : '' }}">
        <span class="d-inline-flex align-items-center gap-2">
            <i class="bi bi-speedometer2"></i>
            <span>{{ __('messages.dashboard') }}</span>
        </span>
    </a>

    <a href="{{ route('bookings.index') }}" class="nav-link-custom d-flex justify-content-between align-items-center {{ request()->routeIs('bookings.*') ? 'active' : '' }}">
        <span class="d-inline-flex align-items-center gap-2">
            <i class="bi bi-calendar2-check"></i>
            <span>{{ $role === 'Customer' ? __('messages.my_booking') : __('messages.booking') }}</span>
        </span>
        @if ($pendingBookingsCount > 0)
            <span class="badge rounded-pill bg-warning text-dark" style="font-size: 0.7rem;">
                {{ $pendingBookingsCount }}
            </span>
        @endif
    </a>

    <a href="{{ $contactUrl }}" class="nav-link-custom d-flex justify-content-between align-items-center {{ request()->routeIs('hotel.contact*') || request()->is('contact*') ? 'active' : '' }}">
        <span class="d-inline-flex align-items-center gap-2">
            <i class="bi bi-telephone"></i>
            <span>{{ __('messages.contact') }}</span>
        </span>
        @if ($unreadMessagesCount > 0)
            <span class="badge rounded-pill bg-danger text-white" style="font-size: 0.7rem;">
                {{ $unreadMessagesCount }}
            </span>
        @endif
    </a>

    @if (in_array($role, ['Admin', 'Cashier'], true))
        @if (Route::has('frontdesk.index'))
            <a href="{{ route('frontdesk.index') }}" class="nav-link-custom {{ request()->routeIs('frontdesk.*') ? 'active' : '' }}">
                <span class="d-inline-flex align-items-center gap-2">
                    <i class="bi bi-building-check"></i>
                    <span>{{ __('messages.front_desk_today') }}</span>
                </span>
            </a>
        @endif

        <a href="{{ route('rooms.index') }}" class="nav-link-custom d-flex justify-content-between align-items-center {{ request()->routeIs('rooms.*') && !request('housekeeping') ? 'active' : '' }}">
            <span class="d-inline-flex align-items-center gap-2">
                <i class="bi bi-door-open"></i>
                <span>{{ __('messages.rooms') }}</span>
            </span>
            @if ($cleaningRoomsCount > 0)
                <span class="badge rounded-pill bg-info text-dark" style="font-size: 0.7rem;">
                    {{ $cleaningRoomsCount }}
                </span>
            @endif
        </a>

        @if (Route::has('housekeeping.index'))
            <a href="{{ route('housekeeping.index') }}" class="nav-link-custom d-flex justify-content-between align-items-center {{ request()->routeIs('housekeeping.*') ? 'active' : '' }}">
                <span class="d-inline-flex align-items-center gap-2">
                    <i class="bi bi-stars"></i>
                    <span>{{ __('messages.housekeeping') }}</span>
                </span>
                @if ($cleaningRoomsCount > 0)
                    <span class="badge rounded-pill bg-info text-dark" style="font-size: 0.7rem;">
                        {{ $cleaningRoomsCount }}
                    </span>
                @endif
            </a>
        @else
            <a href="{{ route('rooms.index', ['housekeeping' => 1]) }}" class="nav-link-custom d-flex justify-content-between align-items-center {{ request()->routeIs('rooms.*') && request('housekeeping') ? 'active' : '' }}">
                <span class="d-inline-flex align-items-center gap-2">
                    <i class="bi bi-stars"></i>
                    <span>{{ __('messages.housekeeping') }}</span>
                </span>
                @if ($cleaningRoomsCount > 0)
                    <span class="badge rounded-pill bg-info text-dark" style="font-size: 0.7rem;">
                        {{ $cleaningRoomsCount }}
                    </span>
                @endif
            </a>
        @endif

        @if (Route::has('customers.index'))
            <a href="{{ route('customers.index') }}" class="nav-link-custom {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                <span class="d-inline-flex align-items-center gap-2">
                    <i class="bi bi-people"></i>
                    <span>{{ __('messages.customers') }}</span>
                </span>
            </a>
        @endif
        @if (Route::has('expenses.index'))
            <a href="{{ route('expenses.index') }}" class="nav-link-custom {{ request()->routeIs('expenses.*') ? 'active' : '' }}">
                <span class="d-inline-flex align-items-center gap-2">
                    <i class="bi bi-wallet2"></i>
                    <span>{{ __('messages.expenses') }}</span>
                </span>
            </a>
        @endif
        @if (Route::has('reports.index'))
            <a href="{{ route('reports.index') }}" class="nav-link-custom {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <span class="d-inline-flex align-items-center gap-2">
                    <i class="bi bi-bar-chart-line"></i>
                    <span>{{ __('messages.reports') }}</span>
                </span>
            </a>
        @endif
        @if (Route::has('reviews.index'))
            <a href="{{ route('reviews.index') }}" class="nav-link-custom d-flex justify-content-between align-items-center {{ request()->routeIs('reviews.*') ? 'active' : '' }}">
                <span class="d-inline-flex align-items-center gap-2">
                    <i class="bi bi-star"></i>
                    <span>{{ __('messages.guest_ratings') }}</span>
                </span>
                @if ($reviewsCount > 0)
                    <span class="badge rounded-pill bg-warning text-dark" style="font-size: 0.7rem;">
                        {{ $reviewsCount }}
                    </span>
                @endif
            </a>
        @endif
    @endif

    @if ($role === 'Admin')
        @if (Route::has('users.index'))
            <a href="{{ route('users.index') }}" class="nav-link-custom {{ request()->routeIs('users.*') ? 'active' : '' }}">
                <span class="d-inline-flex align-items-center gap-2">
                    <i class="bi bi-person-gear"></i>
                    <span>{{ __('messages.user_management') }}</span>
                </span>
            </a>
        @endif
        @if (Route::has('activity-logs.index'))
            <a href="{{ route('activity-logs.index') }}" class="nav-link-custom {{ request()->routeIs('activity-logs.*') ? 'active' : '' }}">
                <span class="d-inline-flex align-items-center gap-2">
                    <i class="bi bi-clock-history"></i>
                    <span>{{ __('messages.activity_logs') }}</span>
                </span>
            </a>
        @endif
        <a href="{{ route('settings.edit') }}" class="nav-link-custom {{ request()->routeIs('settings.*') ? 'active' : '' }}">
            <span class="d-inline-flex align-items-center gap-2">
                <i class="bi bi-gear"></i>
                <span>{{ __('messages.hotel_settings') }}</span>
            </span>
        </a>
    @endif
</aside>