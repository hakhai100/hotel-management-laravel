<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('messages.login') }} - HOTEL Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23ffffff' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='12' cy='12' r='10'/%3E%3Cpath d='M2 12h20'/%3E%3Cpath d='M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z'/%3E%3C/svg%3E">
    <style>
        :root {
            --hotel-teal-dark: #00796b;
            --hotel-teal: #009688;
            --hotel-bg: #334155;
        }
        body {
            background-color: var(--hotel-bg);
            background-image:
                linear-gradient(rgba(15, 23, 42, 0.35), rgba(15, 23, 42, 0.35)),
                url("{{ asset('images/login-bg.jpg') }}");
            background-position: center center;
            background-size: cover;
            background-repeat: no-repeat;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: system-ui, -apple-system, sans-serif;
        }
        .login-card {
            width: 100%;
            max-width: 860px;
            background: rgba(255, 255, 255, 0.97);
            backdrop-filter: blur(6px);
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.35);
            display: flex;
            flex-wrap: wrap;
        }
        .login-left {
            flex: 1 1 360px;
            background: linear-gradient(160deg, var(--hotel-teal), var(--hotel-teal-dark));
            color: #ffffff;
            padding: 40px 32px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }
        .brand-badge {
            letter-spacing: 2px;
            font-weight: 700;
            font-size: 1.3rem;
            margin-bottom: 18px;
        }
        .avatar-frame {
            width: 190px;
            height: 210px;
            border-radius: 10px;
            overflow: hidden;
            background: rgba(255, 255, 255, 0.14);
            border: 2px solid rgba(255, 255, 255, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
        }
        .avatar-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            filter: none;
        }
        .login-right {
            flex: 1 1 420px;
            padding: 44px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
        }
        .btn-teal {
            background-color: var(--hotel-teal);
            border-color: var(--hotel-teal);
            color: #ffffff;
            font-weight: 500;
            padding: 10px;
        }
        .btn-teal:hover {
            background-color: var(--hotel-teal-dark);
            border-color: var(--hotel-teal-dark);
            color: #ffffff;
        }
        .form-control:focus {
            border-color: var(--hotel-teal);
            box-shadow: 0 0 0 0.2rem rgba(0, 150, 136, 0.15);
        }
        .lang-switch {
            display: inline-flex;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            overflow: hidden;
            font-size: 0.78rem;
        }
        .lang-switch a {
            padding: 3px 10px;
            text-decoration: none;
            color: #475569;
            background: #f8fafc;
            font-weight: 600;
        }
        .lang-switch a.active {
            background: var(--hotel-teal);
            color: #ffffff;
        }
    </style>
</head>
<body>
<div class="login-card">
    <div class="login-left">
        <div class="brand-badge">{{ __('messages.hotel_system_brand') }}</div>
        <div class="avatar-frame">
            <img src="{{ asset('images/hotel-banner.jpg') }}"
                 alt="{{ __('messages.hotel_banner_alt') }}"
                 onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
            <span style="display:none; font-size:0.9rem; opacity:0.9;">{{ __('messages.roles_tagline') }}</span>
        </div>
        <div class="small opacity-75">{{ __('messages.hospitality_booking_mgmt') }}</div>
    </div>

    <div class="login-right">
        <div class="d-flex justify-content-end mb-2">
            <div class="lang-switch">
                <a href="{{ url('/lang/en') }}" class="{{ app()->getLocale() === 'en' ? 'active' : '' }}">EN</a>
                <a href="{{ url('/lang/km') }}" class="{{ app()->getLocale() === 'km' ? 'active' : '' }}">ខ្មែរ</a>
            </div>
        </div>

        <h3 class="text-center fw-normal mb-1">{{ __('messages.login') }}</h3>
        <p class="text-center text-muted small mb-4">{{ __('messages.access_to_dashboard') }}</p>

        @if (session('status'))
            <div class="alert alert-success small py-2">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="mb-3">
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       placeholder="{{ __('messages.email_address') }}"
                       required
                       autofocus
                       class="form-control @error('email') is-invalid @enderror">
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <input id="password"
                       type="password"
                       name="password"
                       placeholder="{{ __('messages.password') }}"
                       required
                       class="form-control @error('password') is-invalid @enderror">
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3 small">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                    <label class="form-check-label text-muted" for="remember">{{ __('messages.remember_me') }}</label>
                </div>

                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-muted text-decoration-none">{{ __('messages.forgot_password') }}</a>
                @endif
            </div>

            <button type="submit" class="btn btn-teal w-100 mb-3">{{ __('messages.login') }}</button>

            @if (Route::has('register'))
                <div class="text-center small text-muted">
                    {{ __('messages.dont_have_account') }}
                    <a href="{{ route('register') }}" class="text-dark fw-semibold text-decoration-none">{{ __('messages.register') }}</a>
                </div>
            @endif
        </form>
    </div>
</div>
</body>
</html>