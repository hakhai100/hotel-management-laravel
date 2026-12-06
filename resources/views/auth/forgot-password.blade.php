<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('messages.forgot_password_title') }} - HOTEL Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23ffffff' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='12' cy='12' r='10'/%3E%3Cpath d='M2 12h20'/%3E%3Cpath d='M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z'/%3E%3C/svg%3E">
    <style>
        body { background: #f3f5f7; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .box { width: 100%; max-width: 440px; background: #fff; border-radius: 10px; padding: 32px; box-shadow: 0 10px 28px rgba(0,0,0,0.08); }
        .btn-teal { background: #009688; border-color: #009688; color: #fff; }
        .btn-teal:hover { background: #00796b; border-color: #00796b; color: #fff; }
        .lang-switch {
            display: inline-flex;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            overflow: hidden;
            font-size: 0.75rem;
        }
        .lang-switch a {
            padding: 2px 9px;
            text-decoration: none;
            color: #475569;
            background: #f8fafc;
            font-weight: 600;
        }
        .lang-switch a.active {
            background: #009688;
            color: #ffffff;
        }
    </style>
</head>
<body>
<div class="box">
    <div class="d-flex justify-content-end mb-2">
        <div class="lang-switch">
            <a href="{{ url('/lang/en') }}" class="{{ app()->getLocale() === 'en' ? 'active' : '' }}">EN</a>
            <a href="{{ url('/lang/km') }}" class="{{ app()->getLocale() === 'km' ? 'active' : '' }}">ខ្មែរ</a>
        </div>
    </div>

    <h4 class="fw-semibold mb-1 text-center" style="color: #00796b;">{{ __('messages.forgot_password_title') }}</h4>
    <p class="text-muted small text-center mb-4">{{ __('messages.enter_email_reset_password') }}</p>

    @if(session('status'))
        <div class="alert alert-success small">
            {{ session('status') }}
            @if(session('reset_url'))
                <div class="mt-2">
                    <a href="{{ session('reset_url') }}" class="fw-bold text-decoration-underline">{{ __('messages.open_reset_password_page') }}</a>
                </div>
            @endif
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="mb-3">
            <input type="email" name="email" value="{{ old('email') }}" placeholder="{{ __('messages.email_address') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <button type="submit" class="btn btn-teal w-100 mb-3">{{ __('messages.send_reset_link') }}</button>
        <div class="text-center small">
            <a href="{{ route('login') }}" class="text-muted text-decoration-none">&larr; {{ __('messages.back_to_login') }}</a>
        </div>
    </form>
</div>
</body>
</html>