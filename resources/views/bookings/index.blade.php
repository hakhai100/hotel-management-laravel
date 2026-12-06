@extends('layouts.hotel')

@section('title', __('messages.booking_management') . ' - HOTEL System')

@section('content')
    <style>
        .room-hover-card {
            border-radius: 12px;
            overflow: hidden;
            transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1),
                        box-shadow 0.24s ease,
                        border-color 0.24s ease;
            will-change: transform;
        }
        .room-hover-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.12);
            border-color: var(--hotel-teal) !important;
        }
        .room-hover-card .room-thumb-img {
            transition: transform 0.35s ease;
            display: block;
        }
        .room-hover-card:hover .room-thumb-img {
            transform: scale(1.05);
        }
    </style>

    @php
        $curr = $hotelSetting->currency_symbol ?? '$';
        $rate = ($curr === '៛') ? (float) ($hotelSetting->exchange_rate ?? 4100) : 1;
        $dec = ($curr === '៛') ? 0 : 2;
        $fmtPrice = function (float $usd) use ($curr, $rate, $dec): string {
            return $curr . number_format($usd * $rate, $dec);
        };
        $roleName = auth()->user()->role_name ?? '';
        $isAdmin = $roleName === 'Admin';
        $isCustomer = $roleName === 'Customer';
        $isStaff = in_array($roleName, ['Admin', 'Cashier'], true);

        $abaQrSrc = $hotelSetting->aba_qr_url ?? null;
        $abaAccName = $hotelSetting->aba_account_name ?? '';
        $abaAccNumber = $hotelSetting->aba_account_number ?? '';

        $hName = $hotelSetting->hotel_name ?? 'Kingdom';
        $hAddress = trim((string) ($hotelSetting->address ?? ''));
        if ($hAddress === '') {
            $hAddress = '#27, Watbo Village, Sala Komreuk Commune, Siem Reap, Cambodia, #0481';
        }
        $hLocationDetails = trim((string) ($hotelSetting->location_details ?? ''));
        $hPhone = $hotelSetting->phone ?? '+855 12 345 678';
        $hInTime = $hotelSetting->check_in_time ?? '07:00';
        $hOutTime = $hotelSetting->check_out_time ?? '19:00';
        $hDesc = $hotelSetting->description
            ?? 'Comfortable, safe accommodation with attentive hospitality for your stay and travel.';

        $hasLocation = $hAddress !== '';

        $cleanMapAddress = preg_replace('/,\s*#\d+\s*$/', '', $hAddress);
        $cleanMapAddress = trim((string) $cleanMapAddress);
        if ($cleanMapAddress === '') {
            $cleanMapAddress = $hAddress;
        }
        $mapQuery = urlencode($cleanMapAddress);

        $hasReviewTable = \Illuminate\Support\Facades\Schema::hasTable('hotel_reviews');
        $hasRoomIdCol = $hasReviewTable && \Illuminate\Support\Facades\Schema::hasColumn('hotel_reviews', 'room_id');

        $dbTotalReviews = $totalReviews ?? ($hasReviewTable
            ? \App\Models\HotelReview::count()
            : 0);
        $dbAvgRating = $avgRating ?? ($dbTotalReviews > 0 && $hasReviewTable
            ? round((float) \App\Models\HotelReview::avg('rating'), 1)
            : 5.0);

        $roomRatingsMap = collect();
        if ($hasReviewTable && $hasRoomIdCol) {
            $roomRatingsMap = \App\Models\HotelReview::whereNotNull('room_id')
                ->selectRaw('room_id, AVG(rating) as avg_stars, COUNT(*) as total_count')
                ->groupBy('room_id')
                ->get()
                ->keyBy('room_id');
        }

        $allRoomsForRate = \App\Models\Room::orderBy('room_number')->get();
        $previewRoomsList = \App\Models\Room::with(['bookings' => function ($q) {
            $q->whereNotIn('status', ['CANCELLED', 'CHECKED_OUT'])->orderBy('check_in');
        }])->orderBy('room_number')->get();

        $selectedRoomCat = strtoupper((string) ($roomCategory ?? request('room_category', 'ALL')));

        $galleryCategories = ['Rooms', 'Lobby & Pool', 'Dining', 'Exterior'];
        $galleryItems = collect();

        if (\Illuminate\Support\Facades\Schema::hasTable('hotel_gallery_images') && class_exists(\App\Models\HotelGalleryImage::class)) {
            $uploadedGallery = \App\Models\HotelGalleryImage::latest()->get();
            foreach ($uploadedGallery as $gImg) {
                $catName = in_array($gImg->category, $galleryCategories, true) ? $gImg->category : 'Rooms';
                $galleryItems->push([
                    'id' => $gImg->id,
                    'category' => $catName,
                    'title' => $gImg->title ?: ($hName . ' - ' . $catName),
                    'url' => $gImg->url,
                    'can_delete' => $isAdmin,
                ]);
            }
        }

        if ($galleryItems->isEmpty()) {
            $roomImgs = collect($previewRoomsList)
                ->pluck('image_url')
                ->filter()
                ->unique()
                ->take(6)
                ->values();

            if ($roomImgs->isEmpty() && isset($bookings)) {
                $roomImgs = collect($bookings)
                    ->pluck('room.image_url')
                    ->filter()
                    ->unique()
                    ->take(6)
                    ->values();
            }

            foreach ($roomImgs as $idx => $imgUrl) {
                $galleryItems->push([
                    'id' => null,
                    'category' => 'Rooms',
                    'title' => $hName . ' ' . __('messages.rooms') . ' #' . ($idx + 1),
                    'url' => $imgUrl,
                    'can_delete' => false,
                ]);
            }
        }
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h3 class="fw-normal mb-0">
            {{ $isCustomer ? __('messages.my_bookings_payment') : __('messages.booking_management') }}
        </h3>
        <div class="d-flex gap-2">
            <a href="{{ route('bookings.index', array_merge(request()->query(), ['export' => 'csv'])) }}"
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

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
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

    @if($isStaff && ($cancelledCount ?? 0) > 0)
        <div class="alert alert-warning alert-dismissible fade show d-flex flex-wrap justify-content-between align-items-center gap-3 py-2 px-3 small mb-3 rounded-3 border-0 shadow-sm"
             style="background-color: #fffbeb; color: #78350f; border-left: 4px solid #f59e0b !important;"
             role="alert">
            <div class="d-flex align-items-center gap-2">
                <span class="badge rounded-pill bg-warning text-dark px-2 py-1">{{ $cancelledCount }}</span>
                <span>
                    <strong>{{ __('messages.cancelled_bookings_notice') }}:</strong>
                    {{ __('messages.cancelled_bookings_count_msg', ['count' => $cancelledCount]) }}
                </span>
            </div>

            <div class="d-flex align-items-center gap-2 me-4">
                <a href="{{ route('bookings.index', ['status' => 'CANCELLED']) }}"
                   class="btn btn-sm btn-warning text-dark fw-semibold px-3 py-1 rounded-pill">
                    {{ __('messages.view_cancelled') }} ({{ $cancelledCount }})
                </a>
                @if(Route::has('activity-logs.index'))
                    <a href="{{ route('activity-logs.index', ['search' => 'BOOKING_CANCELLED']) }}"
                       class="btn btn-sm btn-outline-secondary bg-white text-dark fw-medium px-3 py-1 rounded-pill">
                        {{ __('messages.activity_logs') }}
                    </a>
                @endif
            </div>

            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Hotel Location, Details, Photo Gallery & Guest Rating Showcase (Customer & Admin) --}}
    @if($isCustomer || $isAdmin)
        <div class="panel-card mb-4">
            <div class="row g-4 align-items-center">
                <div class="col-lg-7">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <h5 class="fw-bold mb-0" style="color: var(--hotel-teal-dark);">{{ $hName }}</h5>
                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                &#9733; <span>{{ number_format((float) $dbAvgRating, 1) }}</span> / 5.0 (<span>{{ $dbTotalReviews }}</span> {{ __('messages.reviews') }})
                            </span>
                        </div>

                        @if($isAdmin)
                            <div class="d-flex flex-wrap gap-1">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary py-0 px-2"
                                        style="font-size: 0.75rem;"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#adminLocationEditor">
                                    {{ $hasLocation ? __('messages.edit_location') : __('messages.set_location') }}
                                </button>

                                @if($hasLocation || $hLocationDetails !== '')
                                    <form method="POST"
                                          action="{{ Route::has('settings.location.clear') ? route('settings.location.clear') : '#' }}"
                                          class="d-inline"
                                          onsubmit="return confirm(@json(__('messages.confirm_delete_location')));">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="btn btn-sm btn-outline-danger py-0 px-2"
                                                style="font-size: 0.75rem;">
                                            {{ __('messages.delete_location') }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>

                    <p class="text-muted small mb-3">{{ $hDesc }}</p>

                    <div class="row g-2 small mb-3">
                        <div class="col-sm-6">
                            <div class="p-2 rounded-3 border bg-light-subtle h-100">
                                <div class="text-muted" style="font-size: 0.72rem;">{{ __('messages.location_address') }}</div>
                                @if($hasLocation)
                                    <div class="fw-semibold">{{ $hAddress }}</div>
                                    @if($hLocationDetails !== '')
                                        <div class="text-muted mt-1" style="font-size: 0.75rem;">
                                            <strong>{{ __('messages.details') }}:</strong> {{ $hLocationDetails }}
                                        </div>
                                    @endif
                                @else
                                    <div class="text-muted fst-italic">{{ __('messages.no_address_set') }}</div>
                                @endif
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-2 rounded-3 border bg-light-subtle h-100">
                                <div class="text-muted" style="font-size: 0.72rem;">{{ __('messages.checkin_checkout_contact') }}</div>
                                <div class="fw-semibold">{{ __('messages.in_time') }}: {{ $hInTime }} &middot; {{ __('messages.out_time') }}: {{ $hOutTime }}</div>
                                <div class="text-muted" style="font-size: 0.75rem;">{{ __('messages.tel') }}: {{ $hPhone }}</div>
                            </div>
                        </div>
                    </div>

                    @if($isAdmin)
                        <div class="collapse mb-3" id="adminLocationEditor">
                            <div class="p-3 border rounded-3 bg-light-subtle small">
                                <form method="POST"
                                      action="{{ Route::has('settings.location.update') ? route('settings.location.update') : '#' }}"
                                      class="row g-2">
                                    @csrf
                                    @method('PATCH')
                                    <div class="col-md-6">
                                        <label class="form-label small mb-1 fw-semibold">{{ __('messages.address_label') }}</label>
                                        <input type="text"
                                               name="address"
                                               value="{{ old('address', $hAddress) }}"
                                               class="form-control form-control-sm"
                                               placeholder="#27, Watbo Village, Sala Komreuk Commune, Siem Reap, Cambodia, #0481">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small mb-1 fw-semibold">{{ __('messages.location_details_label') }}</label>
                                        <input type="text"
                                               name="location_details"
                                               value="{{ old('location_details', $hLocationDetails) }}"
                                               class="form-control form-control-sm"
                                               placeholder="e.g. Wat Bo area, Siem Reap">
                                    </div>
                                    <div class="col-12 d-flex justify-content-end gap-2 mt-2">
                                        <button type="submit" class="btn btn-sm btn-success px-3">{{ __('messages.save_location') }}</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endif

                    <div class="d-flex flex-wrap gap-2">
                        <button type="button"
                                class="btn btn-sm px-3"
                                style="background-color: var(--hotel-teal); color: #fff;"
                                data-bs-toggle="modal"
                                data-bs-target="#hotelGalleryModal">
                            {{ __('messages.view_hotel_photos') }} ({{ $galleryItems->count() }})
                        </button>

                        <a href="https://www.google.com/maps/search/?api=1&query={{ $mapQuery }}"
                           target="_blank"
                           rel="noopener"
                           class="btn btn-sm btn-outline-primary px-3">
                            {{ __('messages.open_google_maps') }}
                        </a>

                        @if(Route::has('hotel.contact'))
                            <a href="{{ route('hotel.contact') }}"
                               class="btn btn-sm btn-outline-success px-3">
                                {{ __('messages.contact_hotel') }}
                            </a>
                        @endif

                        @if($isCustomer)
                            <button type="button"
                                    class="btn btn-sm btn-outline-warning text-dark px-3"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#guestRateCollapse">
                                {{ __('messages.rate_hotel_room') }}
                            </button>
                        @endif
                    </div>

                    @if($isCustomer)
                        <div class="collapse show mt-3" id="guestRateCollapse">
                            <div class="p-3 border rounded-3 bg-light-subtle small">
                                <form method="POST"
                                      action="{{ Route::has('reviews.store') ? route('reviews.store') : '#' }}"
                                      id="customerRatingForm"
                                      class="row g-2 align-items-end">
                                    @csrf
                                    <div class="col-sm-3">
                                        <label class="form-label small mb-1 fw-semibold">{{ __('messages.room_optional') }}</label>
                                        <select name="room_id" id="rateRoomSelect" class="form-select form-select-sm">
                                            <option value="">{{ __('messages.general_hotel') }}</option>
                                            @foreach($allRoomsForRate as $rItem)
                                                <option value="{{ $rItem->id }}" @selected(old('room_id') == $rItem->id)>
                                                    {{ $rItem->room_number }} ({{ $rItem->room_type }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-sm-3">
                                        <label class="form-label small mb-1 fw-semibold">{{ __('messages.rating_stars') }}</label>
                                        <select name="rating" id="rateStarsSelect" class="form-select form-select-sm" required>
                                            <option value="5">&#9733;&#9733;&#9733;&#9733;&#9733; (5 - {{ __('messages.rating_5') }})</option>
                                            <option value="4">&#9733;&#9733;&#9733;&#9733;&#9734; (4 - {{ __('messages.rating_4') }})</option>
                                            <option value="3">&#9733;&#9733;&#9733;&#9734;&#9734; (3 - {{ __('messages.rating_3') }})</option>
                                            <option value="2">&#9733;&#9733;&#9734;&#9734;&#9734; (2 - {{ __('messages.rating_2') }})</option>
                                            <option value="1">&#9733;&#9734;&#9734;&#9734;&#9734; (1 - {{ __('messages.rating_1') }})</option>
                                        </select>
                                    </div>
                                    <div class="col-sm-4">
                                        <label class="form-label small mb-1 fw-semibold">{{ __('messages.comment_optional') }}</label>
                                        <input type="text"
                                               name="comment"
                                               id="rateCommentInput"
                                               value="{{ old('comment') }}"
                                               class="form-control form-control-sm"
                                               placeholder="{{ __('messages.comment_placeholder') }}">
                                    </div>
                                    <div class="col-sm-2">
                                        <button type="submit" id="submitRatingBtn" class="btn btn-sm btn-success w-100">
                                            {{ __('messages.submit') }}
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="col-lg-5">
                    <div class="rounded-3 overflow-hidden border position-relative" style="height: 230px;">
                        @if($hasLocation)
                            <div class="position-absolute top-0 start-0 m-2 px-2 py-1 rounded bg-white shadow-sm small fw-semibold"
                                 style="z-index: 2; max-width: 85%; font-size: 0.72rem;">
                                &#128205; {{ $hAddress }}
                            </div>
                        @endif
                        <iframe title="{{ $hName }} Live Location Map"
                                src="https://www.google.com/maps?q={{ $mapQuery }}&z=16&output=embed"
                                width="100%"
                                height="100%"
                                style="border: 0;"
                                allowfullscreen
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </div>
                </div>
            </div>
        </div>

        {{-- Hotel Photo Gallery Modal --}}
        <div class="modal fade" id="hotelGalleryModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $hName }} &mdash; {{ __('messages.photo_gallery') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @if($isAdmin)
                            <div class="p-3 mb-4 rounded-3 border bg-light-subtle small">
                                <div class="fw-bold mb-2" style="color: var(--hotel-teal-dark);">
                                    {{ __('messages.admin_upload_photos') }}
                                </div>
                                <form method="POST"
                                      action="{{ Route::has('gallery.store') ? route('gallery.store') : url('/gallery/upload') }}"
                                      enctype="multipart/form-data"
                                      class="row g-2 align-items-end">
                                    @csrf
                                    <div class="col-md-3">
                                        <label class="form-label small mb-1 fw-semibold">{{ __('messages.category') }}</label>
                                        <select name="category" class="form-select form-select-sm" required>
                                            @foreach($galleryCategories as $catOption)
                                                <option value="{{ $catOption }}">{{ $catOption }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small mb-1 fw-semibold">{{ __('messages.caption_title') }}</label>
                                        <input type="text"
                                               name="title"
                                               class="form-control form-control-sm"
                                               placeholder="Deluxe Suite, Pool View...">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small mb-1 fw-semibold">{{ __('messages.select_multiple_photos') }}</label>
                                        <input type="file"
                                               name="images[]"
                                               accept="image/*"
                                               multiple
                                               class="form-control form-control-sm"
                                               required>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" class="btn btn-sm btn-success w-100">{{ __('messages.upload') }}</button>
                                    </div>
                                </form>
                            </div>
                        @endif

                        <div class="d-flex flex-wrap gap-2 mb-3" id="galleryCategoryTabs">
                            <button type="button"
                                    class="btn btn-sm btn-dark rounded-pill px-3 gallery-filter-btn active"
                                    data-category="ALL">
                                {{ __('messages.all') }} ({{ $galleryItems->count() }})
                            </button>
                            @foreach($galleryCategories as $catName)
                                @php $catCount = $galleryItems->where('category', $catName)->count(); @endphp
                                <button type="button"
                                        class="btn btn-sm btn-outline-secondary rounded-pill px-3 gallery-filter-btn"
                                        data-category="{{ $catName }}">
                                    {{ $catName }} ({{ $catCount }})
                                </button>
                            @endforeach
                        </div>

                        @if($galleryItems->isNotEmpty())
                            <div class="row g-3" id="galleryGrid">
                                @foreach($galleryItems as $item)
                                    <div class="col-sm-6 col-md-4 gallery-card-item" data-category="{{ $item['category'] }}">
                                        <div class="border rounded-3 overflow-hidden h-100 d-flex flex-column bg-white">
                                            <div class="position-relative">
                                                <img src="{{ $item['url'] }}"
                                                     alt="{{ $item['title'] }}"
                                                     style="width: 100%; height: 175px; object-fit: cover;">
                                                <span class="badge bg-dark bg-opacity-75 position-absolute top-0 start-0 m-2" style="font-size: 0.7rem;">
                                                    {{ $item['category'] }}
                                                </span>
                                            </div>
                                            <div class="p-2 small d-flex justify-content-between align-items-center gap-2 flex-grow-1">
                                                <span class="fw-semibold text-truncate">{{ $item['title'] }}</span>
                                                @if($item['can_delete'] && !empty($item['id']) && Route::has('gallery.destroy'))
                                                    <form method="POST"
                                                          action="{{ route('gallery.destroy', $item['id']) }}"
                                                          onsubmit="return confirm(@json(__('messages.confirm_delete_photo')));"
                                                          class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit"
                                                                class="btn btn-sm btn-outline-danger py-0 px-2"
                                                                style="font-size: 0.7rem;">
                                                            {{ __('messages.delete') }}
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center text-muted py-4 small">
                                {{ __('messages.no_gallery_photos') }}
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Rooms Cleaning Status (Admin & Cashier) --}}
    @if($isStaff && ($cleaningRooms ?? collect())->isNotEmpty())
        <div class="panel-card mb-4">
            <h6 class="panel-title text-info">{{ __('messages.rooms_cleaning_status') }}</h6>
            <div class="d-flex flex-wrap gap-2">
                @foreach($cleaningRooms as $cRoom)
                    <div class="border rounded-3 px-3 py-2 small d-flex align-items-center gap-2 bg-light">
                        <span class="fw-bold">{{ $cRoom->room_number }}</span>
                        <span class="text-muted">({{ $cRoom->room_type }})</span>
                        <span class="badge bg-info text-dark">CLEANING</span>
                        <form method="POST" action="{{ route('rooms.updateStatus', $cRoom) }}" class="d-inline">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="available">
                            <button type="submit" class="btn btn-sm btn-success py-0 px-2" style="font-size: 0.72rem;">
                                {{ __('messages.mark_available') }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Rooms Preview with Category Tabs (All Room / VIP Category / Normal) + Hover Animation --}}
    <div class="panel-card mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h6 class="panel-title mb-0">{{ __('messages.available_rooms_preview') }}</h6>
            <div class="btn-group btn-group-sm" role="group" aria-label="Booking Room Category">
                <button type="button" class="btn btn-dark active js-booking-cat-btn" data-cat="ALL">All Room</button>
                <button type="button" class="btn btn-outline-warning text-dark js-booking-cat-btn" data-cat="VIP">VIP Category</button>
                <button type="button" class="btn btn-outline-secondary js-booking-cat-btn" data-cat="NORMAL">Normal</button>
            </div>
        </div>

        <div class="row g-3">
            @forelse($previewRoomsList as $room)
                @php
                    $rawRoomStatus = strtolower((string) ($room->status ?? 'available'));
                    $roomStatusUpper = strtoupper($rawRoomStatus);
                    $isRoomSelectable = $rawRoomStatus === 'available';

                    $roomBadgeClass = match ($rawRoomStatus) {
                        'available' => 'bg-success text-white',
                        'booked' => 'bg-primary text-white',
                        'cleaning' => 'bg-info text-dark',
                        'dirty' => 'bg-warning text-dark',
                        'maintenance' => 'bg-danger text-white',
                        default => 'bg-secondary text-white',
                    };

                    $roomTypeLower = strtolower(trim((string) ($room->room_type ?? '')));
                    $roomPriceUsd = (float) ($room->price_per_night ?? 0);
                    $isVipRoom = str_contains($roomTypeLower, 'vip')
                        || str_contains($roomTypeLower, 'deluxe')
                        || str_contains($roomTypeLower, 'deuxe')
                        || str_contains($roomTypeLower, 'suite')
                        || $roomPriceUsd >= 15.0;

                    $roomCategoryKey = $isVipRoom ? 'VIP' : 'NORMAL';
                    $roomCategoryBadge = $isVipRoom ? 'VIP' : 'Normal Room';

                    $activeStays = ($room->bookings ?? collect())
                        ->whereNotIn('status', ['CANCELLED', 'CHECKED_OUT'])
                        ->sortBy('check_in');

                    $roomStat = $roomRatingsMap->get($room->id);
                    $roomReviewCount = (int) ($roomStat->total_count ?? 0);

                    if ($roomReviewCount > 0) {
                        $roomRateValue = round((float) $roomStat->avg_stars, 1);
                    } elseif (isset($room->rating) && (float) $room->rating > 0) {
                        $roomRateValue = round(min(5.0, max(1.0, (float) $room->rating)), 1);
                    } else {
                        $roomRateValue = 4.8;
                    }

                    $roomQualityLabel = match (true) {
                        $roomRateValue >= 4.9 => __('messages.top_quality'),
                        $roomRateValue >= 4.5 => __('messages.high_quality'),
                        $roomRateValue >= 3.8 => __('messages.good_quality'),
                        default => __('messages.standard_quality'),
                    };

                    $filledStars = min(5, max(1, (int) round($roomRateValue)));
                @endphp
                <div class="col-sm-6 col-md-4 col-lg-3 booking-room-card" data-room-cat="{{ $roomCategoryKey }}">
                    <div class="border rounded-3 overflow-hidden h-100 d-flex flex-column bg-white room-hover-card">
                        <div class="overflow-hidden" style="height: 135px;">
                            <img src="{{ $room->image_url }}"
                                 alt="{{ $room->room_number }}"
                                 class="room-thumb-img"
                                 style="width: 100%; height: 135px; object-fit: cover;">
                        </div>
                        <div class="p-3 small flex-grow-1 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold">{{ $room->room_number }}</span>
                                    <span class="badge {{ $roomBadgeClass }}">{{ $roomStatusUpper }}</span>
                                </div>

                                <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                                    <span class="text-muted">{{ $room->room_type }}</span>
                                    @if($isVipRoom)
                                        <span class="badge bg-warning text-dark fw-semibold" style="font-size: 0.68rem;">
                                            {{ $roomCategoryBadge }}
                                        </span>
                                    @else
                                        <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">
                                            {{ $roomCategoryBadge }}
                                        </span>
                                    @endif
                                </div>

                                <div class="d-flex align-items-center justify-content-between gap-1 mb-2">
                                    <span class="text-warning fw-semibold" style="font-size: 0.78rem;">
                                        {{ str_repeat('★', $filledStars) }}{{ str_repeat('☆', 5 - $filledStars) }}
                                        <span class="text-dark ms-1">
                                            {{ number_format($roomRateValue, 1) }}/5{{ $roomReviewCount > 0 ? ' (' . $roomReviewCount . ')' : '' }}
                                        </span>
                                    </span>
                                    <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">
                                        {{ $roomQualityLabel }}
                                    </span>
                                </div>

                                @if($activeStays->isNotEmpty())
                                    <div class="mt-2 pt-2 border-top" style="font-size: 0.72rem;">
                                        <div class="text-danger fw-semibold mb-1">{{ __('messages.booked_dates') }}:</div>
                                        @foreach($activeStays as $stay)
                                            <div class="text-muted">
                                                &bull; {{ \Carbon\Carbon::parse($stay->check_in)->format('m/d') }} &ndash; {{ \Carbon\Carbon::parse($stay->check_out)->format('m/d') }}
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="d-flex justify-content-between align-items-center pt-2 mt-2 border-top gap-1">
                                <span class="fw-semibold text-success">{{ $fmtPrice((float) $room->price_per_night) }}{{ __('messages.per_night') }}</span>
                                @if($isRoomSelectable)
                                    <button type="button"
                                            class="btn btn-sm btn-outline-success js-open-booking-modal"
                                            data-room-id="{{ $room->id }}"
                                            data-room-number="{{ $room->room_number }}"
                                            data-room-type="{{ $room->room_type }}"
                                            data-room-cat="{{ $roomCategoryKey }}"
                                            data-room-cat-label="{{ $roomCategoryBadge }}"
                                            data-room-price-usd="{{ number_format((float) $room->price_per_night, 2, '.', '') }}"
                                            data-room-price-label="{{ $fmtPrice((float) $room->price_per_night) }}{{ __('messages.per_night') }}"
                                            data-room-image="{{ $room->image_url }}">
                                        {{ __('messages.select') }}
                                    </button>
                                @elseif($isStaff && $rawRoomStatus === 'cleaning')
                                    <form method="POST" action="{{ route('rooms.updateStatus', $room) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="available">
                                        <button type="submit" class="btn btn-sm btn-success py-0 px-2" style="font-size: 0.72rem;">
                                            {{ __('messages.mark_available') }}
                                        </button>
                                    </form>
                                @else
                                    <span class="badge {{ $roomBadgeClass }}">{{ $roomStatusUpper }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-muted small py-3">
                    {{ __('messages.no_available_rooms') }}
                </div>
            @endforelse
        </div>
    </div>

    <div class="panel-card mb-4">
        <h6 class="panel-title">{{ __('messages.search_filter_bookings') }}</h6>
        <form method="GET" action="{{ route('bookings.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small">{{ __('messages.search') }}</label>
                <input type="text"
                       name="search"
                       value="{{ $search ?? '' }}"
                       placeholder="{{ __('messages.search_booking_placeholder') }}"
                       class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small">{{ __('messages.status') }}</label>
                <select name="status" class="form-select form-select-sm">
                    @foreach(['ALL' => __('messages.all_statuses'), 'INACTIVE' => 'INACTIVE', 'ACTIVE' => 'ACTIVE', 'CHECKED_IN' => 'CHECKED_IN', 'CHECKED_OUT' => 'CHECKED_OUT', 'CANCELLED' => 'CANCELLED'] as $val => $label)
                        <option value="{{ $val }}" @selected(($status ?? 'ALL') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">{{ __('messages.category') }}</label>
                <select name="room_category" class="form-select form-select-sm">
                    <option value="ALL" @selected($selectedRoomCat === 'ALL')>All Category</option>
                    <option value="VIP" @selected($selectedRoomCat === 'VIP')>VIP</option>
                    <option value="NORMAL" @selected($selectedRoomCat === 'NORMAL')>Normal Room</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">{{ __('messages.room_type') }}</label>
                <select name="room_type" class="form-select form-select-sm">
                    <option value="ALL">{{ __('messages.all_types') }}</option>
                    @foreach($roomTypes ?? [] as $type)
                        <option value="{{ $type }}" @selected(($roomType ?? 'ALL') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label small">{{ __('messages.from_date') }}</label>
                <input type="date" name="from_date" value="{{ $fromDate ?? '' }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-success w-100">{{ __('messages.filter') }}</button>
                <a href="{{ route('bookings.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('messages.reset') }}</a>
            </div>
        </form>
    </div>

    <div class="panel-card">
        <h6 class="panel-title">{{ __('messages.booking_list') }}</h6>
        <div class="table-responsive">
            <table class="table align-middle small mb-0">
                <thead class="text-muted">
                    <tr>
                        <th>{{ __('messages.booking_id') }}</th>
                        <th>{{ __('messages.name') }}</th>
                        <th>{{ __('messages.room') }}</th>
                        <th>{{ __('messages.checkin_checkout_short') }}</th>
                        <th>{{ __('messages.total') }}</th>
                        <th>{{ __('messages.paid') }}</th>
                        <th>{{ __('messages.due') }}</th>
                        <th>{{ __('messages.status') }}</th>
                        <th>{{ __('messages.payment') }}</th>
                        <th>{{ __('messages.extra_history_receipt') }}</th>
                        @if($isStaff)
                            <th>{{ __('messages.booking_status') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                        @php
                            $paidAmount = (float) $booking->payments->where('status', 'PAID')->sum('amount');
                            $dueAmount = max(0, (float) $booking->total_amount - $paidAmount);
                            $bookingDiscount = (float) ($booking->discount_amount ?? $booking->payments->where('status', 'PAID')->sum('discount_amount'));
                            $bookingChange = (float) $booking->payments->where('status', 'PAID')->sum('change_amount');
                            $extraChargesList = $booking->extraCharges ?? collect();
                            $sortedPayments = $booking->payments->sortByDesc(function ($p) {
                                return $p->paid_at ?? $p->created_at;
                            });
                            $defaultPayType = $paidAmount > 0 ? 'Partial' : 'Full';
                            $canCancelBooking = in_array($booking->status, ['INACTIVE', 'PENDING', 'CONFIRMED'], true)
                                && $paidAmount <= 0
                                && Route::has('bookings.cancel');
                            $canDeleteCancelledBooking = $isAdmin
                                && $booking->status === 'CANCELLED'
                                && $paidAmount <= 0
                                && Route::has('bookings.destroy');

                            $bRoomTypeLower = strtolower(trim((string) ($booking->room->room_type ?? '')));
                            $bRoomPriceUsd = (float) ($booking->room->price_per_night ?? 0);
                            $isBookedVip = str_contains($bRoomTypeLower, 'vip')
                                || str_contains($bRoomTypeLower, 'deluxe')
                                || str_contains($bRoomTypeLower, 'deuxe')
                                || str_contains($bRoomTypeLower, 'suite')
                                || $bRoomPriceUsd >= 15.0;
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $booking->booking_code }}</td>
                            <td>
                                <div>{{ $booking->guest_name }}</div>
                                <div class="text-muted" style="font-size: 0.75rem;">{{ $booking->guest_email }}</div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    @if($booking->room)
                                        <img src="{{ $booking->room->image_url }}"
                                             alt="{{ $booking->room->room_number }}"
                                             style="width: 46px; height: 32px; object-fit: cover; border-radius: 4px;">
                                    @endif
                                    <span>{{ $booking->room->room_number ?? '-' }} ({{ $booking->room->room_type ?? '-' }})</span>
                                    @if($isBookedVip)
                                        <span class="badge bg-warning text-dark fw-semibold" style="font-size: 0.68rem;">VIP</span>
                                    @endif
                                </div>
                            </td>
                            <td>{{ $booking->check_in->format('Y-m-d') }} &rarr; {{ $booking->check_out->format('Y-m-d') }}</td>
                            <td>
                                <div class="fw-semibold">{{ $fmtPrice((float) $booking->total_amount) }}</div>
                                @if($bookingDiscount > 0)
                                    <div class="text-info-emphasis" style="font-size: 0.72rem;">
                                        -{{ $fmtPrice($bookingDiscount) }} {{ __('messages.disc_short') }}
                                    </div>
                                @endif
                                @if($extraChargesList->sum('amount') > 0)
                                    <div class="text-warning-emphasis" style="font-size: 0.72rem;">
                                        +{{ $fmtPrice((float) $extraChargesList->sum('amount')) }} {{ __('messages.extra_short') }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-success fw-semibold">
                                <div>{{ $fmtPrice($paidAmount) }}</div>
                                @if($bookingChange > 0)
                                    <div class="text-primary" style="font-size: 0.72rem;">
                                        {{ __('messages.chg_short') }}: {{ $fmtPrice($bookingChange) }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-danger fw-semibold">{{ $fmtPrice($dueAmount) }}</td>
                            <td>
                                <span class="badge-inactive d-inline-block">{{ $booking->status }}</span>
                                <div class="mt-1">
                                    @if($dueAmount <= 0 && $booking->total_amount > 0)
                                        <span class="badge bg-success">{{ __('messages.paid_badge') }}</span>
                                    @elseif($paidAmount > 0)
                                        <span class="badge bg-warning text-dark">{{ __('messages.partial_badge') }}</span>
                                    @else
                                        <span class="badge bg-secondary">{{ __('messages.unpaid_badge') }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if($dueAmount > 0 && $booking->status !== 'CANCELLED')
                                    <button type="button"
                                            class="btn btn-sm btn-success px-3 js-open-payment-modal"
                                            data-action="{{ route('bookings.payments.store', $booking) }}"
                                            data-booking-code="{{ $booking->booking_code }}"
                                            data-guest-name="{{ $booking->guest_name }}"
                                            data-room-label="{{ ($booking->room->room_number ?? '-') . ' (' . ($booking->room->room_type ?? '-') . ')' }}"
                                            data-due-usd="{{ number_format($dueAmount, 2, '.', '') }}"
                                            data-default-type="{{ $defaultPayType }}">
                                        {{ __('messages.pay') }}
                                    </button>
                                @elseif($dueAmount <= 0 && $booking->total_amount > 0)
                                    <span class="badge bg-success">{{ __('messages.paid_in_full') }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    @if($isStaff)
                                        <button type="button"
                                                class="btn btn-sm btn-outline-warning text-dark"
                                                data-bs-toggle="modal"
                                                data-bs-target="#extraChargesModal-{{ $booking->id }}">
                                            + {{ __('messages.extra') }} ({{ $extraChargesList->count() }})
                                        </button>
                                    @endif
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#paymentHistoryModal-{{ $booking->id }}">
                                        {{ __('messages.history') }} ({{ $booking->payments->count() }})
                                    </button>
                                    <a href="{{ route('bookings.receipt', $booking) }}" target="_blank" class="btn btn-sm btn-outline-dark">
                                        {{ __('messages.receipt') }}
                                    </a>
                                    @if($canCancelBooking)
                                        <form method="POST"
                                              action="{{ route('bookings.cancel', $booking) }}"
                                              class="d-inline"
                                              onsubmit="return confirm(@json(__('messages.confirm_cancel_booking')));">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                {{ __('messages.cancel_booking') }}
                                            </button>
                                        </form>
                                    @endif
                                    @if($canDeleteCancelledBooking)
                                        <form method="POST"
                                              action="{{ route('bookings.destroy', $booking) }}"
                                              class="d-inline"
                                              onsubmit="return confirm(@json(__('messages.confirm_delete_booking')));">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                {{ __('messages.delete') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                @if($isStaff)
                                    <div class="modal fade" id="extraChargesModal-{{ $booking->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-lg modal-dialog-centered">
                                            <div class="modal-content text-start">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">{{ __('messages.extra_charges') }} &mdash; {{ $booking->booking_code }} ({{ $booking->guest_name }})</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <form method="POST" action="{{ route('bookings.extra-charges.store', $booking) }}" class="row g-2 mb-3">
                                                        @csrf
                                                        <div class="col-md-3">
                                                            <label class="form-label small mb-1">{{ __('messages.category') }}</label>
                                                            <select name="category" class="form-select form-select-sm" required>
                                                                <option value="Drinks">{{ __('messages.cat_drinks') }}</option>
                                                                <option value="Laundry">{{ __('messages.cat_laundry') }}</option>
                                                                <option value="Late Check-out">{{ __('messages.cat_late_checkout') }}</option>
                                                                <option value="Other">{{ __('messages.cat_other') }}</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label small mb-1">{{ __('messages.item_description') }}</label>
                                                            <input type="text" name="title" placeholder="{{ __('messages.extra_placeholder') }}" class="form-control form-control-sm" required>
                                                        </div>
                                                        <div class="col-md-2">
                                                            <label class="form-label small mb-1">{{ __('messages.qty') }}</label>
                                                            <input type="number" name="quantity" min="1" value="1" class="form-control form-control-sm" required>
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small mb-1">{{ __('messages.unit_price') }} ($)</label>
                                                            <input type="number" step="0.01" min="0.01" name="unit_price" placeholder="0.00" class="form-control form-control-sm" required>
                                                        </div>
                                                        <div class="col-md-9">
                                                            <input type="text" name="note" placeholder="{{ __('messages.note_optional') }}" class="form-control form-control-sm">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <button type="submit" class="btn btn-sm btn-success w-100">+ {{ __('messages.add_charge') }}</button>
                                                        </div>
                                                    </form>

                                                    <div class="table-responsive">
                                                        <table class="table table-sm table-bordered align-middle mb-0 small">
                                                            <thead class="table-light">
                                                                <tr>
                                                                    <th>{{ __('messages.category') }}</th>
                                                                    <th>{{ __('messages.item') }}</th>
                                                                    <th class="text-center">{{ __('messages.qty') }}</th>
                                                                    <th class="text-end">{{ __('messages.unit') }}</th>
                                                                    <th class="text-end">{{ __('messages.amount') }}</th>
                                                                    <th class="text-end">{{ __('messages.action') }}</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @forelse($extraChargesList as $ch)
                                                                    <tr>
                                                                        <td><span class="badge bg-light text-dark border">{{ $ch->category }}</span></td>
                                                                        <td>
                                                                            <div class="fw-semibold">{{ $ch->title }}</div>
                                                                            @if($ch->note)
                                                                                <div class="text-muted" style="font-size: 0.72rem;">{{ $ch->note }}</div>
                                                                            @endif
                                                                        </td>
                                                                        <td class="text-center">{{ $ch->quantity }}</td>
                                                                        <td class="text-end">{{ $fmtPrice((float) $ch->unit_price) }}</td>
                                                                        <td class="text-end fw-semibold text-danger">{{ $fmtPrice((float) $ch->amount) }}</td>
                                                                        <td class="text-end">
                                                                            <form method="POST" action="{{ route('bookings.extra-charges.destroy', [$booking, $ch]) }}" onsubmit="return confirm(@json(__('messages.confirm_delete_charge')));">
                                                                                @csrf
                                                                                @method('DELETE')
                                                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">&times;</button>
                                                                            </form>
                                                                        </td>
                                                                    </tr>
                                                                @empty
                                                                    <tr>
                                                                        <td colspan="6" class="text-center text-muted py-3">{{ __('messages.no_extra_charges') }}</td>
                                                                    </tr>
                                                                @endforelse
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <div class="modal fade" id="paymentHistoryModal-{{ $booking->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-lg modal-dialog-centered">
                                        <div class="modal-content text-start">
                                            <div class="modal-header">
                                                <h5 class="modal-title">{{ __('messages.payment_history') }} &mdash; {{ $booking->booking_code }} ({{ $booking->guest_name }})</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="row g-2 mb-3 small">
                                                    <div class="col-3">
                                                        <div class="p-2 border rounded bg-light">
                                                            <div class="text-muted">{{ __('messages.total_amount') }}</div>
                                                            <div class="fw-bold">{{ $fmtPrice((float) $booking->total_amount) }}</div>
                                                        </div>
                                                    </div>
                                                    <div class="col-3">
                                                        <div class="p-2 border rounded bg-light">
                                                            <div class="text-muted">{{ __('messages.total_paid') }}</div>
                                                            <div class="fw-bold text-success">{{ $fmtPrice($paidAmount) }}</div>
                                                        </div>
                                                    </div>
                                                    <div class="col-3">
                                                        <div class="p-2 border rounded bg-light">
                                                            <div class="text-muted">{{ __('messages.remaining_due') }}</div>
                                                            <div class="fw-bold text-danger">{{ $fmtPrice($dueAmount) }}</div>
                                                        </div>
                                                    </div>
                                                    <div class="col-3">
                                                        <div class="p-2 border rounded bg-light">
                                                            <div class="text-muted">{{ __('messages.change_returned') }}</div>
                                                            <div class="fw-bold text-primary">{{ $fmtPrice($bookingChange) }}</div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="table-responsive">
                                                    <table class="table table-sm table-bordered align-middle mb-0 small">
                                                        <thead class="table-light">
                                                            <tr>
                                                                <th>{{ __('messages.code') }}</th>
                                                                <th>{{ __('messages.paid_at') }}</th>
                                                                <th>{{ __('messages.type') }}</th>
                                                                <th>{{ __('messages.method') }}</th>
                                                                <th>{{ __('messages.discount') }}</th>
                                                                <th>{{ __('messages.received_short') }}</th>
                                                                <th>{{ __('messages.paid') }}</th>
                                                                <th>{{ __('messages.change') }}</th>
                                                                <th>{{ __('messages.note') }}</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @forelse($sortedPayments as $pay)
                                                                @php
                                                                    $pDisc = (float) ($pay->discount_amount ?? 0);
                                                                    $pPaid = (float) $pay->amount;
                                                                    $pRecv = (float) ($pay->received_amount ?? $pPaid);
                                                                    $pChg = (float) ($pay->change_amount ?? max(0, $pRecv - $pPaid));
                                                                @endphp
                                                                <tr>
                                                                    <td class="fw-semibold">{{ $pay->payment_code ?? ('#' . $pay->id) }}</td>
                                                                    <td>{{ optional($pay->paid_at ?? $pay->created_at)->format('Y-m-d H:i') }}</td>
                                                                    <td><span class="badge bg-info text-dark">{{ $pay->payment_type ?? 'Full' }}</span></td>
                                                                    <td>{{ $pay->payment_method }}</td>
                                                                    <td>{{ $pDisc > 0 ? $fmtPrice($pDisc) : '-' }}</td>
                                                                    <td>{{ $fmtPrice($pRecv) }}</td>
                                                                    <td class="text-success fw-semibold">{{ $fmtPrice($pPaid) }}</td>
                                                                    <td class="text-primary fw-semibold">{{ $pChg > 0 ? $fmtPrice($pChg) : '-' }}</td>
                                                                    <td>{{ $pay->note ?? '-' }}</td>
                                                                </tr>
                                                            @empty
                                                                <tr>
                                                                    <td colspan="9" class="text-center text-muted py-3">{{ __('messages.no_payment_history') }}</td>
                                                                </tr>
                                                            @endforelse
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            @if($isStaff)
                                <td>
                                    <form method="POST" action="{{ route('bookings.updateStatus', $booking) }}" class="d-flex gap-1 mb-1">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="form-select form-select-sm" style="width: 130px;">
                                            @foreach(['INACTIVE', 'ACTIVE', 'CHECKED_IN', 'CHECKED_OUT', 'CANCELLED'] as $st)
                                                <option value="{{ $st }}" @selected($booking->status === $st)>{{ $st }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('messages.update') }}</button>
                                    </form>

                                    <div class="d-flex gap-1">
                                        @if(!in_array($booking->status, ['CHECKED_IN', 'CHECKED_OUT', 'CANCELLED'], true))
                                            <form method="POST" action="{{ route('bookings.quickStatus', [$booking, 'checkin']) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-primary py-0 px-2" style="font-size: 0.72rem;">
                                                    {{ __('messages.check_in') }}
                                                </button>
                                            </form>
                                        @endif

                                        @if($booking->status === 'CHECKED_IN')
                                            <form method="POST" action="{{ route('bookings.quickStatus', [$booking, 'checkout']) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-dark py-0 px-2" style="font-size: 0.72rem;">
                                                    {{ __('messages.check_out') }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isStaff ? 11 : 10 }}" class="text-center text-muted py-3">
                                {{ __('messages.no_bookings_found') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($bookings, 'links') && $bookings->total() > 0)
            <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 pt-2 border-top small text-muted gap-2">
                <div>
                    {{ __('messages.showing') }} {{ $bookings->firstItem() }} {{ __('messages.to') }} {{ $bookings->lastItem() }}
                    {{ __('messages.of') }} {{ $bookings->total() }} {{ __('messages.entries') }}
                </div>
                <div>
                    {{ $bookings->links('pagination::bootstrap-5') }}
                </div>
            </div>
        @endif
    </div>

    {{-- Select Room Booking Pop-up Modal --}}
    <div class="modal fade" id="selectRoomBookingModal" tabindex="-1" aria-labelledby="selectRoomBookingModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('bookings.store') }}" id="modalBookingForm">
                    @csrf
                    <input type="hidden" name="room_id" id="modalBookingRoomId" value="{{ old('room_id') }}">

                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-0" id="selectRoomBookingModalLabel">{{ __('messages.new_booking') }}</h5>
                            <div class="small text-muted d-flex flex-wrap align-items-center gap-1 mt-1">
                                <span>{{ __('messages.room') }}: <strong id="modalRoomTitle">-</strong></span>
                                <span>&middot;</span>
                                <span class="text-success fw-semibold" id="modalRoomRate">-</span>
                                <span id="modalRoomHeaderCatBadge" class="badge bg-warning text-dark d-none" style="font-size: 0.7rem;">VIP</span>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body small">
                        <div class="d-flex align-items-center gap-3 p-2 mb-3 rounded-3 border bg-light-subtle">
                            <img id="modalRoomImg"
                                 src=""
                                 alt=""
                                 style="width: 84px; height: 58px; object-fit: cover; border-radius: 8px;">
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-bold" id="modalRoomHeading">-</span>
                                    <span id="modalRoomBodyCatBadge" class="badge bg-warning text-dark d-none" style="font-size: 0.7rem;">VIP</span>
                                </div>
                                <div class="text-muted" id="modalRoomSub">-</div>
                            </div>
                            <div class="text-end">
                                <div class="text-muted" style="font-size: 0.72rem;">{{ __('messages.total') }}</div>
                                <div class="fw-bold text-success fs-6" id="modalEstimatedTotal">-</div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">{{ __('messages.guest_name') }}</label>
                                <input type="text" name="guest_name" id="modalGuestName" value="{{ old('guest_name', auth()->user()->name) }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">{{ __('messages.guest_email') }}</label>
                                <input type="email" name="guest_email" id="modalGuestEmail" value="{{ old('guest_email', auth()->user()->email) }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">{{ __('messages.phone') }}</label>
                                <input type="text" name="guest_phone" id="modalGuestPhone" value="{{ old('guest_phone') }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">{{ __('messages.id_card_number') }}</label>
                                <input type="text" name="aadhar_number" id="modalAadhar" value="{{ old('aadhar_number') }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">{{ __('messages.check_in') }}</label>
                                <input type="date" name="check_in" id="modalCheckIn" value="{{ old('check_in', now()->toDateString()) }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">{{ __('messages.check_out') }}</label>
                                <input type="date" name="check_out" id="modalCheckOut" value="{{ old('check_out', now()->addDay()->toDateString()) }}" class="form-control form-control-sm" required>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                        <button type="submit" class="btn btn-success btn-sm px-4">{{ __('messages.create_booking') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Cashier Payment Option Modal --}}
    <div class="modal fade" id="cashierPaymentModal" tabindex="-1" aria-labelledby="cashierPaymentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="#" id="cashierPaymentForm">
                    @csrf
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title mb-0" id="cashierPaymentModalLabel">{{ __('messages.payment_change_calculator') }}</h5>
                            <div class="small text-muted">
                                {{ __('messages.booking') }}: <strong id="payModalCode">-</strong> &middot;
                                {{ __('messages.guest') }}: <strong id="payModalGuest">-</strong> &middot;
                                {{ __('messages.room') }}: <strong id="payModalRoom">-</strong>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body small">
                        <div class="row g-2 mb-3 text-center">
                            <div class="col-4">
                                <div class="p-2 rounded-3 border bg-light-subtle">
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ __('messages.due_amount') }}</div>
                                    <div class="fw-bold text-danger" id="payModalDueDisplay">$0.00</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded-3 border bg-light-subtle">
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ __('messages.discount') }}</div>
                                    <div class="fw-bold text-info-emphasis" id="payModalDiscountDisplay">$0.00</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded-3 border bg-light-subtle">
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ __('messages.net_payable') }}</div>
                                    <div class="fw-bold text-success" id="payModalPayableDisplay">$0.00</div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label small mb-1 fw-semibold">{{ __('messages.payment_type') }}</label>
                                <select name="payment_type" id="payModalType" class="form-select form-select-sm" required>
                                    <option value="Full">{{ __('messages.type_full') }}</option>
                                    <option value="Deposit">{{ __('messages.type_deposit') }}</option>
                                    <option value="Partial">{{ __('messages.type_partial') }}</option>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small mb-1 fw-semibold">{{ __('messages.payment_method') }}</label>
                                <select name="payment_method" id="payModalMethod" class="form-select form-select-sm" required>
                                    <option value="Cash">{{ __('messages.cash') }}</option>
                                    <option value="ABA/KHQR">{{ __('messages.aba_khqr') }}</option>
                                    <option value="Card">{{ __('messages.card') }}</option>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small mb-1 fw-semibold">{{ __('messages.discount') }} (%)</label>
                                <div class="input-group input-group-sm">
                                    <input type="number"
                                           step="0.01"
                                           min="0"
                                           max="100"
                                           name="discount_percent"
                                           id="payModalDiscountPct"
                                           value="0"
                                           class="form-control form-control-sm">
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small mb-1 fw-semibold text-success">{{ __('messages.guest_cash_received') }} ($)</label>
                                <input type="number"
                                       step="0.01"
                                       min="0.01"
                                       name="amount"
                                       id="payModalReceivedInput"
                                       value="0.00"
                                       class="form-control form-control-sm fw-semibold"
                                       required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small mb-1 fw-semibold">{{ __('messages.note_optional') }}</label>
                                <input type="text"
                                       name="note"
                                       id="payModalNote"
                                       placeholder="{{ __('messages.note') }}..."
                                       class="form-control form-control-sm">
                            </div>
                        </div>

                        <div class="p-3 rounded-3 border bg-primary-subtle border-primary-subtle d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <div class="fw-bold text-primary">{{ __('messages.change_to_return') }}</div>
                                <div class="text-muted" id="payModalChangeKhr" style="font-size: 0.75rem;"></div>
                            </div>
                            <div class="fs-5 fw-bold text-primary" id="payModalChangeDisplay">$0.00</div>
                        </div>

                        <div class="p-3 rounded-3 border bg-light-subtle text-center d-none" id="payModalAbaBox">
                            <div class="fw-semibold mb-2">{{ __('messages.aba_scan_pay') }}</div>
                            @if($abaQrSrc)
                                <img src="{{ $abaQrSrc }}"
                                     alt="ABA Bank QR Code"
                                     class="border rounded-2 bg-white p-2 mb-2"
                                     style="width: 190px; height: 190px; object-fit: contain;">
                            @else
                                <div class="text-danger small mb-2">
                                    {{ __('messages.no_qr_configured') }}
                                </div>
                            @endif
                            @if($abaAccName || $abaAccNumber)
                                <div class="small fw-semibold">
                                    {{ $abaAccName }} @if($abaAccNumber)<span class="text-muted">({{ $abaAccNumber }})</span>@endif
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                        <button type="submit" class="btn btn-success btn-sm px-4" id="payModalSubmitBtn">
                            {{ __('messages.confirm_save_payment') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const currSymbol = @json($curr);
            const exRate = Number(@json($rate));
            const decPlaces = Number(@json($dec));
            const submittingText = @json(__('messages.submitting'));

            function formatMoneyDisplay(usdVal) {
                const val = Math.max(0, Number(usdVal) || 0) * exRate;
                return currSymbol + val.toLocaleString('en-US', {
                    minimumFractionDigits: decPlaces,
                    maximumFractionDigits: decPlaces
                });
            }

            function formatUsdDisplay(usdVal) {
                return '$' + Math.max(0, Number(usdVal) || 0).toFixed(2);
            }

            // Booking Room Category Tabs (All Room / VIP Category / Normal)
            const catBtns = document.querySelectorAll('.js-booking-cat-btn');
            const roomCards = document.querySelectorAll('.booking-room-card');
            catBtns.forEach(btn => {
                btn.addEventListener('click', function () {
                    const targetCat = this.dataset.cat || 'ALL';

                    catBtns.forEach(b => {
                        b.classList.remove('active', 'btn-dark', 'btn-warning');
                        if (b.dataset.cat === 'VIP') {
                            b.classList.add('btn-outline-warning', 'text-dark');
                        } else if (b.dataset.cat === 'NORMAL') {
                            b.classList.add('btn-outline-secondary');
                        } else {
                            b.classList.add('btn-outline-dark');
                        }
                    });

                    this.classList.remove('btn-outline-dark', 'btn-outline-warning', 'btn-outline-secondary');
                    if (targetCat === 'VIP') {
                        this.classList.add('active', 'btn-warning', 'text-dark');
                    } else {
                        this.classList.add('active', 'btn-dark');
                    }

                    roomCards.forEach(card => {
                        const cardCat = card.dataset.roomCat || 'NORMAL';
                        card.style.display = (targetCat === 'ALL' || cardCat === targetCat) ? '' : 'none';
                    });
                });
            });

            // Select Room Pop-up Modal Logic
            const bookingModalEl = document.getElementById('selectRoomBookingModal');
            if (bookingModalEl && typeof bootstrap !== 'undefined') {
                const bookingModal = new bootstrap.Modal(bookingModalEl);
                const roomIdInput = document.getElementById('modalBookingRoomId');
                const roomTitleEl = document.getElementById('modalRoomTitle');
                const roomRateEl = document.getElementById('modalRoomRate');
                const roomHeadingEl = document.getElementById('modalRoomHeading');
                const roomSubEl = document.getElementById('modalRoomSub');
                const roomImgEl = document.getElementById('modalRoomImg');
                const headerCatBadge = document.getElementById('modalRoomHeaderCatBadge');
                const bodyCatBadge = document.getElementById('modalRoomBodyCatBadge');
                const estTotalEl = document.getElementById('modalEstimatedTotal');
                const checkInInput = document.getElementById('modalCheckIn');
                const checkOutInput = document.getElementById('modalCheckOut');

                let selectedPriceUsd = 0;

                function updateModalEstimate() {
                    if (!estTotalEl || !checkInInput || !checkOutInput) return;
                    const d1 = new Date(checkInInput.value);
                    const d2 = new Date(checkOutInput.value);
                    let nights = 1;
                    if (!isNaN(d1.getTime()) && !isNaN(d2.getTime()) && d2 > d1) {
                        nights = Math.max(1, Math.round((d2 - d1) / (1000 * 60 * 60 * 24)));
                    }
                    estTotalEl.textContent = formatMoneyDisplay(selectedPriceUsd * nights);
                }

                document.querySelectorAll('.js-open-booking-modal').forEach(btn => {
                    btn.addEventListener('click', function () {
                        const rId = this.dataset.roomId || '';
                        const rNum = this.dataset.roomNumber || '-';
                        const rType = this.dataset.roomType || '-';
                        const rCat = this.dataset.roomCat || 'NORMAL';
                        const rCatLabel = this.dataset.roomCatLabel || 'VIP';
                        const rPriceLabel = this.dataset.roomPriceLabel || '';
                        const rImg = this.dataset.roomImage || '';
                        selectedPriceUsd = parseFloat(this.dataset.roomPriceUsd || '0') || 0;

                        if (roomIdInput) roomIdInput.value = rId;
                        if (roomTitleEl) roomTitleEl.textContent = `${rNum} (${rType})`;
                        if (roomRateEl) roomRateEl.textContent = rPriceLabel;
                        if (roomHeadingEl) roomHeadingEl.textContent = `${rNum} — ${rType}`;
                        if (roomSubEl) roomSubEl.textContent = rPriceLabel;
                        if (roomImgEl) {
                            roomImgEl.src = rImg;
                            roomImgEl.alt = rNum;
                        }

                        const showVip = rCat === 'VIP';
                        if (headerCatBadge) {
                            headerCatBadge.textContent = rCatLabel;
                            headerCatBadge.classList.toggle('d-none', !showVip);
                        }
                        if (bodyCatBadge) {
                            bodyCatBadge.textContent = rCatLabel;
                            bodyCatBadge.classList.toggle('d-none', !showVip);
                        }

                        updateModalEstimate();
                        bookingModal.show();
                    });
                });

                if (checkInInput) checkInInput.addEventListener('change', updateModalEstimate);
                if (checkOutInput) checkOutInput.addEventListener('change', updateModalEstimate);
            }

            // Cashier Payment Modal Logic
            const payModalEl = document.getElementById('cashierPaymentModal');
            const payForm = document.getElementById('cashierPaymentForm');

            if (payModalEl && payForm && typeof bootstrap !== 'undefined') {
                const payModal = new bootstrap.Modal(payModalEl);
                const codeEl = document.getElementById('payModalCode');
                const guestEl = document.getElementById('payModalGuest');
                const roomEl = document.getElementById('payModalRoom');
                const dueEl = document.getElementById('payModalDueDisplay');
                const discEl = document.getElementById('payModalDiscountDisplay');
                const payableEl = document.getElementById('payModalPayableDisplay');
                const typeSelect = document.getElementById('payModalType');
                const methodSelect = document.getElementById('payModalMethod');
                const discPctInput = document.getElementById('payModalDiscountPct');
                const recvInput = document.getElementById('payModalReceivedInput');
                const noteInput = document.getElementById('payModalNote');
                const changeEl = document.getElementById('payModalChangeDisplay');
                const changeKhrEl = document.getElementById('payModalChangeKhr');
                const abaBox = document.getElementById('payModalAbaBox');

                let currentDueUsd = 0;

                function recalcModal(autoSyncReceived = false) {
                    let pct = parseFloat(discPctInput ? discPctInput.value : '0') || 0;
                    if (pct < 0) pct = 0;
                    if (pct > 100) pct = 100;

                    const discUsd = +(currentDueUsd * (pct / 100)).toFixed(2);
                    const netPayableUsd = Math.max(0, +(currentDueUsd - discUsd).toFixed(2));

                    if (autoSyncReceived && recvInput) {
                        recvInput.value = netPayableUsd.toFixed(2);
                    }

                    const receivedUsd = parseFloat(recvInput ? recvInput.value : '0') || 0;
                    const isCash = !methodSelect || methodSelect.value === 'Cash';
                    const changeUsd = isCash ? Math.max(0, +(receivedUsd - netPayableUsd).toFixed(2)) : 0;

                    if (dueEl) dueEl.textContent = formatMoneyDisplay(currentDueUsd);
                    if (discEl) discEl.textContent = formatMoneyDisplay(discUsd);
                    if (payableEl) payableEl.textContent = formatMoneyDisplay(netPayableUsd);
                    if (changeEl) changeEl.textContent = formatMoneyDisplay(changeUsd);

                    if (changeKhrEl) {
                        if (changeUsd > 0) {
                            const khrChange = Math.round(changeUsd * (exRate > 1 ? exRate : 4100)).toLocaleString('en-US');
                            changeKhrEl.textContent = 'USD: ' + formatUsdDisplay(changeUsd) + ' · KHR: ៛' + khrChange;
                        } else {
                            changeKhrEl.textContent = '';
                        }
                    }

                    if (abaBox) {
                        const isAba = methodSelect && methodSelect.value === 'ABA/KHQR';
                        abaBox.classList.toggle('d-none', !isAba);
                    }
                }

                document.querySelectorAll('.js-open-payment-modal').forEach(btn => {
                    btn.addEventListener('click', function () {
                        currentDueUsd = parseFloat(this.dataset.dueUsd || '0') || 0;
                        payForm.action = this.dataset.action || '#';

                        if (codeEl) codeEl.textContent = this.dataset.bookingCode || '-';
                        if (guestEl) guestEl.textContent = this.dataset.guestName || '-';
                        if (roomEl) roomEl.textContent = this.dataset.roomLabel || '-';

                        if (discPctInput) discPctInput.value = '0';
                        if (recvInput) recvInput.value = currentDueUsd.toFixed(2);
                        if (noteInput) noteInput.value = '';
                        if (methodSelect) methodSelect.value = 'Cash';
                        if (typeSelect && this.dataset.defaultType) {
                            typeSelect.value = this.dataset.defaultType;
                        }

                        recalcModal(false);
                        payModal.show();
                    });
                });

                if (discPctInput) {
                    discPctInput.addEventListener('input', () => recalcModal(true));
                }
                if (recvInput) {
                    recvInput.addEventListener('input', () => recalcModal(false));
                }
                if (methodSelect) {
                    methodSelect.addEventListener('change', () => recalcModal(false));
                }
            }

            const ratingForm = document.getElementById('customerRatingForm');
            const submitRatingBtn = document.getElementById('submitRatingBtn');
            if (ratingForm && submitRatingBtn) {
                ratingForm.addEventListener('submit', function () {
                    submitRatingBtn.disabled = true;
                    submitRatingBtn.textContent = submittingText;
                });
            }

            const filterBtns = document.querySelectorAll('.gallery-filter-btn');
            const galleryCards = document.querySelectorAll('.gallery-card-item');
            filterBtns.forEach(btn => {
                btn.addEventListener('click', function () {
                    const selectedCat = this.dataset.category || 'ALL';

                    filterBtns.forEach(b => {
                        b.classList.remove('active', 'btn-dark');
                        b.classList.add('btn-outline-secondary');
                    });
                    this.classList.remove('btn-outline-secondary');
                    this.classList.add('active', 'btn-dark');

                    galleryCards.forEach(card => {
                        const cardCat = card.dataset.category || '';
                        if (selectedCat === 'ALL' || cardCat === selectedCat) {
                            card.style.display = '';
                        } else {
                            card.style.display = 'none';
                        }
                    });
                });
            });
        })();
    </script>
    @endpush
@endsection