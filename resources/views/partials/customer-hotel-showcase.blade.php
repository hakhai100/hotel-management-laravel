@php
    $hName = $hotelSetting->hotel_name ?? 'HOTEL Kingdom';
    $hAddress = $hotelSetting->address ?? 'Phnom Penh, Cambodia';
    $hPhone = $hotelSetting->phone ?? '+855 12 345 678';
    $hInTime = $hotelSetting->check_in_time ?? '14:00';
    $hOutTime = $hotelSetting->check_out_time ?? '12:00';
    $hDesc = $hotelSetting->description ?? 'សណ្ឋាគារផ្តល់នូវផាសុកភាព សុវត្ថិភាព និងសេវាកម្មរហ័សរួសរាយរាក់ទាក់សម្រាប់ការស្នាក់នៅ និងដំណើរកម្សាន្តរបស់លោកអ្នក។';

    // ប្រមូលរូបភាព Hotel Gallery ពី rooms ដែលមានស្រាប់ ឬ fallback រូបភាព
    $galleryImages = collect($availableRooms ?? [])
        ->pluck('image_url')
        ->filter()
        ->unique()
        ->take(6)
        ->values();

    if ($galleryImages->isEmpty() && isset($bookings)) {
        $galleryImages = collect($bookings)
            ->pluck('room.image_url')
            ->filter()
            ->unique()
            ->take(6)
            ->values();
    }

    $mapQuery = urlencode($hName . ' ' . $hAddress);
@endphp

<div class="panel-card mb-4">
    <div class="row g-4 align-items-center">
        {{-- ព័ត៌មានសណ្ឋាគារ & Location --}}
        <div class="col-lg-7">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <h5 class="fw-bold mb-0" style="color: var(--hotel-teal-dark);">{{ $hName }}</h5>
                <span class="badge bg-success-subtle text-success border border-success-subtle">
                    &#9733; <span id="avgRatingDisplay">4.8</span> / 5.0 (<span id="ratingCountDisplay">24</span> reviews)
                </span>
            </div>

            <p class="text-muted small mb-3">{{ $hDesc }}</p>

            <div class="row g-2 small mb-3">
                <div class="col-sm-6">
                    <div class="p-2 rounded-3 border bg-light-subtle">
                        <div class="text-muted" style="font-size: 0.72rem;">Location / Address</div>
                        <div class="fw-semibold">{{ $hAddress }}</div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="p-2 rounded-3 border bg-light-subtle">
                        <div class="text-muted" style="font-size: 0.72rem;">Check-in / Check-out &amp; Contact</div>
                        <div class="fw-semibold">In: {{ $hInTime }} &middot; Out: {{ $hOutTime }}</div>
                        <div class="text-muted" style="font-size: 0.75rem;">Tel: {{ $hPhone }}</div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button type="button"
                        class="btn btn-sm btn-teal px-3"
                        style="background-color: var(--hotel-teal); color: #fff;"
                        data-bs-toggle="modal"
                        data-bs-target="#hotelGalleryModal">
                    មើលរូបភាពសណ្ឋាគារ ({{ $galleryImages->count() }})
                </button>

                <a href="https://www.google.com/maps/search/?api=1&query={{ $mapQuery }}"
                   target="_blank"
                   rel="noopener"
                   class="btn btn-sm btn-outline-primary px-3">
                    មើលទីតាំងលើ Google Maps
                </a>

                <button type="button"
                        class="btn btn-sm btn-outline-warning text-dark px-3"
                        data-bs-toggle="collapse"
                        data-bs-target="#guestRateCollapse">
                    វាយតម្លៃសណ្ឋាគារ (Rate)
                </button>
            </div>

            {{-- Form វាយតម្លៃផ្កាយ --}}
            <div class="collapse mt-3" id="guestRateCollapse">
                <div class="p-3 border rounded-3 bg-light-subtle small">
                    <form id="customerRatingForm" class="row g-2 align-items-end">
                        <div class="col-sm-4">
                            <label class="form-label small mb-1 fw-semibold">Rating (ផ្កាយ)</label>
                            <select id="rateStarsSelect" class="form-select form-select-sm">
                                <option value="5">&#9733;&#9733;&#9733;&#9733;&#9733; (5 - ល្អឥតខ្ចោះ)</option>
                                <option value="4">&#9733;&#9733;&#9733;&#9733;&#9734; (4 - ល្អណាស់)</option>
                                <option value="3">&#9733;&#9733;&#9733;&#9734;&#9734; (3 - មធ្យម)</option>
                                <option value="2">&#9733;&#9733;&#9734;&#9734;&#9734; (2 - គួរកែលម្អ)</option>
                                <option value="1">&#9733;&#9734;&#9734;&#9734;&#9734; (1 - មិនពេញចិត្ត)</option>
                            </select>
                        </div>
                        <div class="col-sm-5">
                            <label class="form-label small mb-1 fw-semibold">មតិយោបល់ (Optional)</label>
                            <input type="text" id="rateCommentInput" class="form-control form-control-sm" placeholder="បន្ទប់ស្អាត សេវាកម្មល្អ...">
                        </div>
                        <div class="col-sm-3">
                            <button type="submit" class="btn btn-sm btn-success w-100">ផ្ញើការវាយតម្លៃ</button>
                        </div>
                    </form>
                    <div id="rateFeedbackMsg" class="text-success small mt-2 d-none"></div>
                </div>
            </div>
        </div>

        {{-- Embedded Map Preview --}}
        <div class="col-lg-5">
            <div class="rounded-3 overflow-hidden border" style="height: 215px;">
                <iframe title="{{ $hName }} Location Map"
                        src="https://www.google.com/maps?q={{ $mapQuery }}&output=embed"
                        width="100%"
                        height="100%"
                        style="border: 0;"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        </div>
    </div>
</div>

{{-- Modal មើលរូបភាពសណ្ឋាគារ --}}
<div class="modal fade" id="hotelGalleryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ $hName }} &mdash; Photo Gallery</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @if($galleryImages->isNotEmpty())
                    <div class="row g-3">
                        @foreach($galleryImages as $imgUrl)
                            <div class="col-sm-6 col-md-4">
                                <div class="border rounded-3 overflow-hidden h-100">
                                    <img src="{{ $imgUrl }}"
                                         alt="{{ $hName }}"
                                         style="width: 100%; height: 165px; object-fit: cover;">
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center text-muted py-4 small">
                        មិនទាន់មានរូបភាពសណ្ឋាគារនៅឡើយទេ។
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const form = document.getElementById('customerRatingForm');
        if (!form) return;

        const avgEl = document.getElementById('avgRatingDisplay');
        const countEl = document.getElementById('ratingCountDisplay');
        const msgEl = document.getElementById('rateFeedbackMsg');
        const starsSelect = document.getElementById('rateStarsSelect');
        const commentInput = document.getElementById('rateCommentInput');

        let totalScore = 4.8 * 24;
        let totalCount = 24;

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const stars = parseInt(starsSelect.value || '5', 10);
            totalScore += stars;
            totalCount += 1;

            const newAvg = (totalScore / totalCount).toFixed(1);
            if (avgEl) avgEl.textContent = newAvg;
            if (countEl) countEl.textContent = String(totalCount);

            if (msgEl) {
                const note = commentInput.value.trim();
                msgEl.textContent = `អរគុណសម្រាប់ការវាយតម្លៃ ${stars} ផ្កាយ!` + (note ? ` ("${note}")` : '');
                msgEl.classList.remove('d-none');
            }
            commentInput.value = '';
        });
    })();
</script>
@endpush