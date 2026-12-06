@extends('layouts.hotel')

@section('title', __('messages.contact_hotel_info') . ' - HOTEL System')

@section('content')
    @php
        $roleName = auth()->user()->role_name ?? '';
        $isAdmin = $roleName === 'Admin';
        $isStaff = in_array($roleName, ['Admin', 'Cashier'], true);

        $hName = $hotelSetting->hotel_name ?? 'Kingdom';
        $hPhone = $hotelSetting->phone ?? '+855 12 345 678';
        $hEmail = $hotelSetting->contact_email ?? 'info@kingdomhotel.com';
        $hAddress = $hotelSetting->address ?? '#27, Watbo Village, Sala Komreuk Commune, Siem Reap, Cambodia';
        $hInTime = $hotelSetting->check_in_time ?? '07:00';
        $hOutTime = $hotelSetting->check_out_time ?? '19:00';
        $hDesc = $hotelSetting->description ?? 'Comfortable, safe accommodation with attentive hospitality for your stay and travel.';

        $telegramRaw = trim((string) ($hotelSetting->telegram_url ?? ''));
        if ($telegramRaw === '') {
            $telegramLink = 'https://t.me/hakhaihero01';
        } elseif (preg_match('#^https?://#i', $telegramRaw)) {
            $telegramLink = $telegramRaw;
        } else {
            $cleanUser = preg_replace('#^(t\.me/|telegram\.me/|@)#i', '', $telegramRaw);
            $telegramLink = 'https://t.me/' . trim((string) $cleanUser, '/');
        }

        $facebookRaw = trim((string) ($hotelSetting->facebook_url ?? ''));
        if ($facebookRaw === '') {
            $facebookLink = 'https://www.facebook.com/';
        } elseif (preg_match('#^https?://#i', $facebookRaw)) {
            $facebookLink = $facebookRaw;
        } else {
            $facebookLink = 'https://www.facebook.com/' . ltrim($facebookRaw, '/');
        }

        $telHref = 'tel:' . preg_replace('/[^0-9+]/', '', $hPhone);
        $mapQuery = urlencode(preg_replace('/,\s*#\d+\s*$/', '', $hAddress));
        $inboxList = $messages ?? collect();
        $customerMsgList = $myMessages ?? collect();
        $unreadCount = method_exists($inboxList, 'getCollection')
            ? $inboxList->getCollection()->where('status', 'UNREAD')->count()
            : collect($inboxList)->where('status', 'UNREAD')->count();
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h3 class="fw-normal mb-0">{{ __('messages.contact_hotel_info') }}</h3>
            <div class="text-muted small">{{ __('messages.contact_subtitle', ['hotel' => $hName]) }}</div>
        </div>

        @if($isAdmin)
            <button type="button"
                    class="btn btn-sm btn-outline-primary px-3"
                    data-bs-toggle="collapse"
                    data-bs-target="#adminSocialEditor">
                {{ __('messages.edit_social_links') }}
            </button>
        @endif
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

    {{-- Admin Edit Contact & Social Links --}}
    @if($isAdmin)
        <div class="collapse mb-4" id="adminSocialEditor">
            <div class="panel-card">
                <h6 class="panel-title">{{ __('messages.admin_update_contact_links') }}</h6>
                <form method="POST" action="{{ route('hotel.contact.updateLinks') }}" class="row g-3 small">
                    @csrf
                    @method('PATCH')
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">{{ __('messages.phone_number') }}</label>
                        <input type="text" name="phone" value="{{ old('phone', $hPhone) }}" class="form-control form-control-sm" placeholder="+855 12 345 678">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">{{ __('messages.telegram_link_username') }}</label>
                        <input type="text" name="telegram_url" value="{{ old('telegram_url', $telegramRaw !== '' ? $telegramRaw : 'https://t.me/hakhaihero01') }}" class="form-control form-control-sm" placeholder="https://t.me/hakhaihero01">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">{{ __('messages.facebook_page_url') }}</label>
                        <input type="text" name="facebook_url" value="{{ old('facebook_url', $facebookRaw) }}" class="form-control form-control-sm" placeholder="https://facebook.com/kingdomhotel">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">{{ __('messages.contact_email') }}</label>
                        <input type="email" name="contact_email" value="{{ old('contact_email', $hEmail) }}" class="form-control form-control-sm" placeholder="info@kingdomhotel.com">
                    </div>
                    <div class="col-12 d-flex justify-content-end">
                        <button type="submit" class="btn btn-sm btn-success px-4">{{ __('messages.save_contact_links') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Quick Contact Cards (Telegram, Facebook, Call Now, Email) --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="panel-card h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="text-muted small mb-1">{{ __('messages.telegram_support') }}</div>
                    <h6 class="fw-bold mb-1" style="color: #0088cc;">{{ __('messages.telegram_account') }}</h6>
                    <p class="text-muted small mb-3">{{ __('messages.telegram_desc') }}</p>
                </div>
                <a href="{{ $telegramLink }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm text-white w-100" style="background-color: #0088cc;">
                    {{ __('messages.message_on_telegram') }}
                </a>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="panel-card h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="text-muted small mb-1">{{ __('messages.official_social_page') }}</div>
                    <h6 class="fw-bold mb-1" style="color: #1877f2;">{{ __('messages.facebook_page') }}</h6>
                    <p class="text-muted small mb-3">{{ __('messages.facebook_desc') }}</p>
                </div>
                <a href="{{ $facebookLink }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm text-white w-100" style="background-color: #1877f2;">
                    {{ __('messages.visit_facebook_page') }}
                </a>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="panel-card h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="text-muted small mb-1">{{ __('messages.reception_hotline_24_7') }}</div>
                    <h6 class="fw-bold text-success mb-1">{{ $hPhone }}</h6>
                    <p class="text-muted small mb-3">{{ __('messages.hotline_desc') }}</p>
                </div>
                <a href="{{ $telHref }}" class="btn btn-sm btn-success w-100">
                    {{ __('messages.contact_now_call') }}
                </a>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="panel-card h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="text-muted small mb-1">{{ __('messages.email_and_hours') }}</div>
                    <h6 class="fw-bold mb-1" style="color: var(--hotel-teal-dark);">{{ $hEmail }}</h6>
                    <p class="text-muted small mb-3">{{ __('messages.checkin_short_lbl') }}: {{ $hInTime }} &middot; {{ __('messages.checkout_short_lbl') }}: {{ $hOutTime }}</p>
                </div>
                <a href="mailto:{{ $hEmail }}" class="btn btn-sm btn-outline-dark w-100">
                    {{ __('messages.send_email') }}
                </a>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        {{-- Direct Message Form --}}
        <div class="col-lg-6">
            <div class="panel-card h-100">
                <h6 class="panel-title">{{ __('messages.send_message_to', ['hotel' => $hName]) }}</h6>
                <form method="POST" action="{{ route('hotel.contact.send') }}" class="row g-3 small">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">{{ __('messages.your_name') }}</label>
                        <input type="text" name="sender_name" value="{{ old('sender_name', auth()->user()->name ?? '') }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">{{ __('messages.phone_telegram') }}</label>
                        <input type="text" name="sender_phone" value="{{ old('sender_phone') }}" class="form-control form-control-sm" placeholder="+855 ...">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">{{ __('messages.subject') }}</label>
                        <input type="text" name="subject" value="{{ old('subject') }}" class="form-control form-control-sm" placeholder="{{ __('messages.subject_placeholder') }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">{{ __('messages.message') }}</label>
                        <textarea name="message" rows="4" class="form-control form-control-sm" placeholder="{{ __('messages.message_placeholder') }}" required>{{ old('message') }}</textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-sm btn-success px-4">{{ __('messages.send_message_now') }}</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- About Hotel & Live Map --}}
        <div class="col-lg-6">
            <div class="panel-card h-100 d-flex flex-column justify-content-between">
                <div class="mb-3">
                    <h6 class="panel-title">{{ __('messages.about_hotel_and_location', ['hotel' => $hName]) }}</h6>
                    <p class="text-muted small mb-2">{{ $hDesc }}</p>
                    <div class="small fw-semibold mb-2">&#128205; {{ $hAddress }}</div>
                </div>
                <div class="rounded-3 overflow-hidden border" style="height: 220px;">
                    <iframe title="{{ $hName }} Map"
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

    {{-- Guest Messages Inbox + Reply (Admin & Cashier Only) --}}
    @if($isStaff)
        <div class="panel-card">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <h6 class="panel-title mb-0">
                    {{ __('messages.guest_messages_inbox') }}
                    @if($unreadCount > 0)
                        <span class="badge bg-warning text-dark ms-2">{{ $unreadCount }} {{ __('messages.unread') }}</span>
                    @endif
                </h6>
                <span class="text-muted small">{{ __('messages.visible_admin_cashier') }}</span>
            </div>

            <div class="table-responsive">
                <table class="table align-middle small mb-0">
                    <thead class="text-muted">
                        <tr>
                            <th>{{ __('messages.sender') }}</th>
                            <th>{{ __('messages.phone_telegram') }}</th>
                            <th>{{ __('messages.subject_and_message') }}</th>
                            <th>{{ __('messages.hotel_reply') }}</th>
                            <th>{{ __('messages.time') }}</th>
                            <th>{{ __('messages.status') }}</th>
                            <th class="text-end">{{ __('messages.action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($inboxList as $msg)
                            <tr>
                                <td class="fw-semibold">{{ $msg->sender_name }}</td>
                                <td>{{ $msg->sender_phone ?: '-' }}</td>
                                <td style="max-width: 280px;">
                                    <div class="fw-semibold">{{ $msg->subject }}</div>
                                    <div class="text-muted">{{ $msg->message }}</div>
                                </td>
                                <td style="max-width: 280px;">
                                    @if(!empty($msg->admin_reply))
                                        <div class="p-2 rounded bg-success-subtle border border-success-subtle">
                                            <div class="text-dark">{{ $msg->admin_reply }}</div>
                                            <div class="text-muted mt-1" style="font-size: 0.7rem;">
                                                {{ __('messages.by') }} {{ $msg->replied_by ?? __('messages.staff') }}
                                                @if($msg->replied_at)
                                                    &middot; {{ $msg->replied_at->format('Y-m-d H:i') }}
                                                @endif
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-muted fst-italic">{{ __('messages.no_reply_yet') }}</span>
                                    @endif
                                </td>
                                <td class="text-muted">{{ optional($msg->created_at)->format('Y-m-d H:i') }}</td>
                                <td>
                                    @if($msg->status === 'REPLIED' || !empty($msg->admin_reply))
                                        <span class="badge bg-success">{{ __('messages.replied_badge') }}</span>
                                    @elseif($msg->status === 'UNREAD')
                                        <span class="badge bg-warning text-dark">{{ __('messages.unread_badge') }}</span>
                                    @else
                                        <span class="badge bg-secondary">{{ __('messages.read_badge') }}</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                        <button type="button"
                                                class="btn btn-sm btn-success py-0 px-2"
                                                style="font-size: 0.72rem;"
                                                data-bs-toggle="modal"
                                                data-bs-target="#replyMessageModal-{{ $msg->id }}">
                                            {{ !empty($msg->admin_reply) ? __('messages.edit_reply') : __('messages.reply') }}
                                        </button>

                                        @if(Route::has('hotel.contact.markRead') && empty($msg->admin_reply))
                                            <form method="POST" action="{{ route('hotel.contact.markRead', $msg) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.72rem;">
                                                    {{ $msg->status === 'UNREAD' ? __('messages.mark_read') : __('messages.mark_unread') }}
                                                </button>
                                            </form>
                                        @endif

                                        @if(Route::has('hotel.contact.destroy'))
                                            <form method="POST" action="{{ route('hotel.contact.destroy', $msg) }}" onsubmit="return confirm(@json(__('messages.confirm_delete_message')));">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 0.72rem;">
                                                    {{ __('messages.delete') }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>

                                    {{-- Reply Modal --}}
                                    <div class="modal fade" id="replyMessageModal-{{ $msg->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content text-start">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">{{ __('messages.reply_to', ['name' => $msg->sender_name]) }}</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <form method="POST" action="{{ route('hotel.contact.reply', $msg) }}">
                                                    @csrf
                                                    <div class="modal-body small">
                                                        <div class="p-2 rounded bg-light border mb-3">
                                                            <div class="fw-semibold">{{ __('messages.subject') }}: {{ $msg->subject }}</div>
                                                            <div class="text-muted mt-1">{{ $msg->message }}</div>
                                                        </div>
                                                        <label class="form-label fw-semibold">{{ __('messages.your_reply_message') }}</label>
                                                        <textarea name="admin_reply"
                                                                  rows="4"
                                                                  class="form-control form-control-sm"
                                                                  placeholder="{{ __('messages.reply_placeholder', ['name' => $msg->sender_name]) }}"
                                                                  required>{{ old('admin_reply', $msg->admin_reply) }}</textarea>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                                                        <button type="submit" class="btn btn-sm btn-success px-4">{{ __('messages.send_reply') }}</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-3">{{ __('messages.no_guest_messages') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(method_exists($inboxList, 'links') && $inboxList->total() > 0)
                <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 pt-2 border-top small text-muted gap-2">
                    <div>
                        {{ __('messages.showing') }} {{ $inboxList->firstItem() }} {{ __('messages.to') }} {{ $inboxList->lastItem() }}
                        {{ __('messages.of') }} {{ $inboxList->total() }} {{ __('messages.messages_unit') }}
                    </div>
                    <div>
                        {{ $inboxList->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            @endif
        </div>
    @else
        {{-- Customer Sent Messages & Replies from Hotel --}}
        <div class="panel-card">
            <h6 class="panel-title">{{ __('messages.my_messages_replies_from', ['hotel' => $hName]) }}</h6>
            <div class="table-responsive">
                <table class="table align-middle small mb-0">
                    <thead class="text-muted">
                        <tr>
                            <th>{{ __('messages.subject') }}</th>
                            <th>{{ __('messages.my_message') }}</th>
                            <th>{{ __('messages.reply_from_hotel') }}</th>
                            <th>{{ __('messages.sent_at') }}</th>
                            <th>{{ __('messages.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customerMsgList as $cMsg)
                            <tr>
                                <td class="fw-semibold">{{ $cMsg->subject }}</td>
                                <td style="max-width: 300px;">{{ $cMsg->message }}</td>
                                <td style="max-width: 340px;">
                                    @if(!empty($cMsg->admin_reply))
                                        <div class="p-2 rounded bg-success-subtle border border-success-subtle">
                                            <div class="fw-semibold text-success mb-1">
                                                {{ $cMsg->replied_by ?? $hName }}:
                                            </div>
                                            <div class="text-dark">{{ $cMsg->admin_reply }}</div>
                                            @if($cMsg->replied_at)
                                                <div class="text-muted mt-1" style="font-size: 0.7rem;">
                                                    {{ $cMsg->replied_at->format('Y-m-d H:i') }}
                                                </div>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-muted fst-italic">{{ __('messages.waiting_hotel_reply') }}</span>
                                    @endif
                                </td>
                                <td class="text-muted">{{ optional($cMsg->created_at)->format('Y-m-d H:i') }}</td>
                                <td>
                                    @if(!empty($cMsg->admin_reply))
                                        <span class="badge bg-success">{{ __('messages.replied_badge') }}</span>
                                    @else
                                        <span class="badge bg-warning text-dark">{{ __('messages.pending_badge') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">{{ __('messages.no_sent_messages') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(method_exists($customerMsgList, 'links') && $customerMsgList->total() > 0)
                <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 pt-2 border-top small text-muted gap-2">
                    <div>
                        {{ __('messages.showing') }} {{ $customerMsgList->firstItem() }} {{ __('messages.to') }} {{ $customerMsgList->lastItem() }}
                        {{ __('messages.of') }} {{ $customerMsgList->total() }} {{ __('messages.messages_unit') }}
                    </div>
                    <div>
                        {{ $customerMsgList->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            @endif
        </div>
    @endif
@endsection