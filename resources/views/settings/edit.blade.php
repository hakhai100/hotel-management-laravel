@extends('layouts.hotel')

@section('title', __('messages.hotel_settings') . ' - HOTEL System')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h3 class="fw-normal mb-1">{{ __('messages.hotel_system_settings') }}</h3>
            <div class="text-muted small">{{ __('messages.hotel_settings_subtitle') }}</div>
        </div>
        <span class="badge rounded-pill px-3 py-2" style="background-color: #e6f7f5; color: #00796b;">
            {{ __('messages.admin_only') }}
        </span>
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

    <div class="panel-card">
        <h6 class="panel-title">{{ __('messages.general_hotel_configuration') }}</h6>

        <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="row g-3">
            @csrf
            @method('PUT')

            <div class="col-md-6">
                <label class="form-label small fw-semibold">{{ __('messages.hotel_name') }}</label>
                <input type="text"
                       name="hotel_name"
                       value="{{ old('hotel_name', $setting->hotel_name) }}"
                       class="form-control"
                       required>
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-semibold">{{ __('messages.phone_number') }}</label>
                <input type="text"
                       name="phone"
                       value="{{ old('phone', $setting->phone) }}"
                       class="form-control">
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-semibold">{{ __('messages.address') }}</label>
                <input type="text"
                       name="address"
                       value="{{ old('address', $setting->address) }}"
                       class="form-control">
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">{{ __('messages.currency_symbol') }}</label>
                <select name="currency_symbol" class="form-select" required>
                    <option value="$" @selected(old('currency_symbol', $setting->currency_symbol) === '$')>$ (USD)</option>
                    <option value="៛" @selected(old('currency_symbol', $setting->currency_symbol) === '៛')>៛ (KHR)</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">{{ __('messages.one_usd_equals_khr') }}</label>
                <input type="number"
                       step="0.01"
                       min="1"
                       name="exchange_rate"
                       value="{{ old('exchange_rate', $setting->exchange_rate ?? 4100) }}"
                       class="form-control"
                       required>
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-semibold">{{ __('messages.check_in_time') }}</label>
                <input type="time"
                       name="check_in_time"
                       value="{{ old('check_in_time', $setting->check_in_time) }}"
                       class="form-control"
                       required>
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-semibold">{{ __('messages.check_out_time') }}</label>
                <input type="time"
                       name="check_out_time"
                       value="{{ old('check_out_time', $setting->check_out_time) }}"
                       class="form-control"
                       required>
            </div>

            <div class="col-12 pt-2">
                <hr class="my-1">
                <h6 class="panel-title mt-3 mb-2">{{ __('messages.aba_khqr_payment_config') }}</h6>
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-semibold">{{ __('messages.aba_qr_image_hint') }}</label>
                <input type="file"
                       name="aba_qr"
                       accept="image/jpeg,image/png,image/webp"
                       class="form-control">
                @if(!empty($setting->aba_qr_url))
                    <div class="mt-2 d-flex align-items-center gap-3">
                        <img src="{{ $setting->aba_qr_url }}"
                             alt="Current ABA QR"
                             style="width: 96px; height: 96px; object-fit: contain; border: 1px solid #e5e7eb; border-radius: 8px; padding: 4px; background: #fff;">
                        <span class="text-muted small">{{ __('messages.current_qr_image_hint') }}</span>
                    </div>
                @endif
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">{{ __('messages.aba_account_name') }}</label>
                <input type="text"
                       name="aba_account_name"
                       value="{{ old('aba_account_name', $setting->aba_account_name) }}"
                       placeholder="e.g. KINGDOM HOTEL"
                       class="form-control">
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">{{ __('messages.aba_account_number') }}</label>
                <input type="text"
                       name="aba_account_number"
                       value="{{ old('aba_account_number', $setting->aba_account_number) }}"
                       placeholder="e.g. 000 123 456"
                       class="form-control">
            </div>

            <div class="col-12 d-flex justify-content-end pt-2">
                <button type="submit" class="btn btn-success px-4">{{ __('messages.save_settings') }}</button>
            </div>
        </form>
    </div>
@endsection