@extends('layouts.hotel')

@section('title', __('messages.rooms') . ' - HOTEL System')

@section('content')
    @php
        $curr = $hotelSetting->currency_symbol ?? '$';
        $rate = ($curr === '៛') ? (float) ($hotelSetting->exchange_rate ?? 4100) : 1;
        $dec = ($curr === '៛') ? 0 : 2;
        $fmtPrice = function (float $usd) use ($curr, $rate, $dec): string {
            return $curr . number_format($usd * $rate, $dec);
        };
        $roomStatuses = [
            'available' => __('messages.available'),
            'booked' => __('messages.booked'),
            'cleaning' => __('messages.cleaning'),
            'dirty' => __('messages.dirty'),
            'maintenance' => __('messages.maintenance'),
        ];

        $defaultRoomTypes = ['Single', 'Double', 'Deluxe', 'Suite', 'VIP'];
        $existingRoomTypes = collect($roomTypes ?? [])
            ->merge($rooms->pluck('room_type'))
            ->filter(function ($t) {
                if (!is_string($t) || trim($t) === '') {
                    return false;
                }
                return strtolower(trim($t)) !== 'deuxe';
            })
            ->map(fn ($t) => trim($t))
            ->unique()
            ->values()
            ->all();

        $roomTypeOptions = collect($defaultRoomTypes)
            ->merge($existingRoomTypes)
            ->unique()
            ->values()
            ->all();
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h3 class="fw-normal mb-0">{{ __('messages.rooms_management') }}</h3>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="text-muted small me-1">{{ __('messages.total_rooms') }}: <strong>{{ $rooms->count() }}</strong></span>
            <a href="{{ route('rooms.index', array_merge(request()->query(), ['export' => 'csv'])) }}"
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
        <h6 class="panel-title">{{ __('messages.add_new_room') }}</h6>
        <form method="POST" action="{{ route('rooms.store') }}" enctype="multipart/form-data" class="row g-3">
            @csrf
            <div class="col-md-2">
                <label class="form-label small">{{ __('messages.room_number') }}</label>
                <input type="text" name="room_number" value="{{ old('room_number') }}" placeholder="{{ __('messages.room_number_placeholder') }}" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small">{{ __('messages.room_type') }}</label>
                <select name="room_type" class="form-select" required>
                    <option value="">-- {{ __('messages.room_type') }} --</option>
                    @foreach($roomTypeOptions as $typeOption)
                        <option value="{{ $typeOption }}" @selected(old('room_type') === $typeOption)>
                            {{ $typeOption }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">{{ __('messages.price_per_night_usd') }}</label>
                <input type="number" step="0.01" min="0" name="price_per_night" value="{{ old('price_per_night') }}" placeholder="0.00" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small">{{ __('messages.status') }}</label>
                <select name="status" class="form-select">
                    @foreach($roomStatuses as $val => $label)
                        <option value="{{ $val }}" @selected(old('status', 'available') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">{{ __('messages.room_photo_max_3mb') }}</label>
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control">
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <button type="submit" class="btn btn-success w-100">{{ __('messages.add') }}</button>
            </div>
        </form>
    </div>

    <div class="panel-card mb-4">
        <h6 class="panel-title">{{ __('messages.search_filter_rooms') }}</h6>
        <form method="GET" action="{{ route('rooms.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small">{{ __('messages.search') }}</label>
                <input type="text"
                       name="search"
                       value="{{ $search ?? '' }}"
                       placeholder="{{ __('messages.search_room_placeholder') }}"
                       class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label small">{{ __('messages.status') }}</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="ALL" @selected(($status ?? 'ALL') === 'ALL')>{{ __('messages.all_statuses') }}</option>
                    @foreach($roomStatuses as $val => $label)
                        <option value="{{ $val }}" @selected(($status ?? 'ALL') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">{{ __('messages.room_type') }}</label>
                <select name="room_type" class="form-select form-select-sm">
                    <option value="ALL">{{ __('messages.all_types') }}</option>
                    @foreach($roomTypeOptions as $type)
                        <option value="{{ $type }}" @selected(($roomType ?? 'ALL') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-success w-100">{{ __('messages.filter') }}</button>
                <a href="{{ route('rooms.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('messages.reset') }}</a>
            </div>
        </form>
    </div>

    <div class="panel-card">
        <h6 class="panel-title">{{ __('messages.rooms_list') }}</h6>
        <div class="table-responsive">
            <table class="table align-middle small mb-0">
                <thead class="text-muted">
                    <tr>
                        <th>{{ __('messages.photo') }}</th>
                        <th>{{ __('messages.room_number') }}</th>
                        <th>{{ __('messages.room_type') }}</th>
                        <th>{{ __('messages.price_per_night') }}</th>
                        <th>{{ __('messages.bookings') }}</th>
                        <th>{{ __('messages.status') }}</th>
                        <th class="text-end">{{ __('messages.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rooms as $room)
                        @php
                            $statusBadgeClass = match($room->status) {
                                'available' => 'bg-success',
                                'booked' => 'bg-warning text-dark',
                                'cleaning' => 'bg-info text-dark',
                                'dirty' => 'bg-danger',
                                'maintenance' => 'bg-secondary',
                                default => 'bg-secondary',
                            };
                            $statusLabel = $roomStatuses[$room->status] ?? strtoupper($room->status);
                            $bookingsCount = $room->bookings_count ?? (method_exists($room, 'bookings') ? $room->bookings()->count() : 0);
                            $editTypeOptions = collect($roomTypeOptions)
                                ->when(!empty($room->room_type), fn ($c) => $c->push(trim((string) $room->room_type)))
                                ->unique()
                                ->values()
                                ->all();
                        @endphp
                        <tr>
                            <td>
                                <img src="{{ $room->image_url }}"
                                     alt="{{ $room->room_number }}"
                                     style="width: 72px; height: 48px; object-fit: cover; border-radius: 6px; border: 1px solid #e5e7eb;">
                            </td>
                            <td class="fw-semibold">{{ $room->room_number }}</td>
                            <td>{{ $room->room_type }}</td>
                            <td>{{ $fmtPrice((float) $room->price_per_night) }}</td>
                            <td>{{ $bookingsCount }}</td>
                            <td>
                                <span class="badge {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
                                @if(in_array($room->status, ['cleaning', 'dirty'], true))
                                    <form method="POST" action="{{ route('rooms.updateStatus', $room) }}" class="d-inline-block ms-1">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="available">
                                        <button type="submit" class="btn btn-sm btn-success py-0 px-2" style="font-size: 0.7rem;">
                                            {{ __('messages.mark_available') }}
                                        </button>
                                    </form>
                                @elseif($room->status === 'available')
                                    <form method="POST" action="{{ route('rooms.updateStatus', $room) }}" class="d-inline-block ms-1">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="cleaning">
                                        <button type="submit" class="btn btn-sm btn-outline-info py-0 px-2" style="font-size: 0.7rem;">
                                            {{ __('messages.cleaning_action') }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-secondary js-room-detail-btn"
                                            data-room-number="{{ $room->room_number }}"
                                            data-room-type="{{ $room->room_type }}"
                                            data-price="{{ $fmtPrice((float) $room->price_per_night) }}"
                                            data-bookings="{{ $bookingsCount }}"
                                            data-status="{{ $statusLabel }}"
                                            data-badge-class="{{ $statusBadgeClass }}"
                                            data-image="{{ $room->image_url }}">
                                        {{ __('messages.detail') }}
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editRoomModal-{{ $room->id }}">
                                        {{ __('messages.edit') }}
                                    </button>
                                    <form method="POST" action="{{ route('rooms.destroy', $room) }}" onsubmit="return confirm(@json(__('messages.confirm_delete_room', ['room' => $room->room_number])));">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('messages.delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        <div class="modal fade" id="editRoomModal-{{ $room->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form method="POST" action="{{ route('rooms.update', $room) }}" enctype="multipart/form-data">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header">
                                            <h5 class="modal-title">{{ __('messages.edit_room_title', ['room' => $room->room_number]) }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body text-start">
                                            <div class="mb-3 text-center">
                                                <img src="{{ $room->image_url }}"
                                                     alt="{{ $room->room_number }}"
                                                     style="width: 100%; max-height: 170px; object-fit: cover; border-radius: 8px;">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small">{{ __('messages.room_number') }}</label>
                                                <input type="text" name="room_number" value="{{ $room->room_number }}" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small">{{ __('messages.room_type') }}</label>
                                                <select name="room_type" class="form-select" required>
                                                    @foreach($editTypeOptions as $typeOption)
                                                        <option value="{{ $typeOption }}" @selected($room->room_type === $typeOption)>
                                                            {{ $typeOption }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small">{{ __('messages.price_per_night_usd') }}</label>
                                                <input type="number" step="0.01" min="0" name="price_per_night" value="{{ $room->price_per_night }}" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small">{{ __('messages.status') }}</label>
                                                <select name="status" class="form-select">
                                                    @foreach($roomStatuses as $val => $label)
                                                        <option value="{{ $val }}" @selected($room->status === $val)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="mb-0">
                                                <label class="form-label small">{{ __('messages.change_room_photo_max_3mb') }}</label>
                                                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control">
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                                            <button type="submit" class="btn btn-success btn-sm">{{ __('messages.save_changes') }}</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-3">{{ __('messages.no_rooms_found') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Room Detail Pop-up Modal --}}
    <div class="modal fade" id="roomDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="roomDetailModalTitle">{{ __('messages.room_detail') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-start">
                    <div class="mb-3 text-center">
                        <img src=""
                             alt=""
                             id="roomDetailImg"
                             style="width: 100%; max-height: 210px; object-fit: cover; border-radius: 10px; border: 1px solid #e5e7eb;">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">{{ __('messages.room_number') }}</label>
                        <div class="form-control bg-light fw-semibold" id="roomDetailNumber">-</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">{{ __('messages.room_type') }}</label>
                        <div class="form-control bg-light fw-semibold" id="roomDetailType">-</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">{{ __('messages.price_per_night') }}</label>
                        <div class="form-control bg-light fw-semibold text-success" id="roomDetailPrice">-</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">{{ __('messages.bookings') }}</label>
                        <div class="form-control bg-light fw-semibold" id="roomDetailBookings">0</div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small">{{ __('messages.status') }}</label>
                        <div>
                            <span class="badge bg-success" id="roomDetailStatus">{{ __('messages.available') }}</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const modalEl = document.getElementById('roomDetailModal');
            if (!modalEl || typeof bootstrap === 'undefined') return;

            const detailModal = new bootstrap.Modal(modalEl);
            const titleEl = document.getElementById('roomDetailModalTitle');
            const imgEl = document.getElementById('roomDetailImg');
            const numEl = document.getElementById('roomDetailNumber');
            const typeEl = document.getElementById('roomDetailType');
            const priceEl = document.getElementById('roomDetailPrice');
            const bookingsEl = document.getElementById('roomDetailBookings');
            const statusEl = document.getElementById('roomDetailStatus');
            const roomPrefixText = @json(__('messages.room'));
            const detailSuffixText = @json(__('messages.detail'));
            const availableText = @json(__('messages.available'));

            document.querySelectorAll('.js-room-detail-btn').forEach(btn => {
                btn.addEventListener('click', function () {
                    const roomNum = this.dataset.roomNumber || '-';
                    const badgeClass = this.dataset.badgeClass || 'bg-secondary';

                    if (titleEl) titleEl.textContent = roomPrefixText + ' ' + roomNum + ' ' + detailSuffixText;
                    if (imgEl) {
                        imgEl.src = this.dataset.image || '';
                        imgEl.alt = roomNum;
                    }
                    if (numEl) numEl.textContent = roomNum;
                    if (typeEl) typeEl.textContent = this.dataset.roomType || '-';
                    if (priceEl) priceEl.textContent = this.dataset.price || '-';
                    if (bookingsEl) bookingsEl.textContent = this.dataset.bookings || '0';
                    if (statusEl) {
                        statusEl.className = 'badge ' + badgeClass;
                        statusEl.textContent = this.dataset.status || availableText;
                    }

                    detailModal.show();
                });
            });
        })();
    </script>
    @endpush
@endsection