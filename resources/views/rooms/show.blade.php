<div class="row g-3 align-items-center small">
    <div class="col-md-4">
        <img src="{{ $room->image_url }}"
             alt="{{ $room->room_number }}"
             style="width: 100%; height: 190px; object-fit: cover; border-radius: 8px; border: 1px solid #e5e7eb;">
    </div>
    <div class="col-md-8">
        <div class="row g-3">
            <div class="col-sm-6">
                <div class="text-muted">Room Number</div>
                <div class="fw-semibold fs-6">{{ $room->room_number }}</div>
            </div>
            <div class="col-sm-6">
                <div class="text-muted">Room Type</div>
                <div class="fw-semibold fs-6">{{ $room->room_type }}</div>
            </div>
            <div class="col-sm-6">
                <div class="text-muted">Price / Night</div>
                <div class="fw-semibold fs-6">${{ number_format($room->price_per_night, 2) }}</div>
            </div>
            <div class="col-sm-6">
                <div class="text-muted">Status</div>
                <div class="mt-1"><span class="badge-inactive">{{ strtoupper($room->status) }}</span></div>
            </div>
        </div>
    </div>
</div>