<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('messages.register') }} - HOTEL Management</title>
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
        .auth-card {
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
        .auth-left {
            flex: 1 1 340px;
            background: linear-gradient(160deg, var(--hotel-teal), var(--hotel-teal-dark));
            color: #ffffff;
            padding: 40px 32px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }
        .auth-right {
            flex: 1 1 440px;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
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
<div class="auth-card">
    <div class="auth-left">
        <div class="fw-bold fs-4 mb-2" style="letter-spacing: 2px;">{{ __('messages.hotel_system_brand') }}</div>
        <div class="small opacity-75">{{ __('messages.create_customer_account') }}</div>
    </div>

    <div class="auth-right">
        <div class="d-flex justify-content-end mb-2">
            <div class="lang-switch">
                <a href="{{ url('/lang/en') }}" class="{{ app()->getLocale() === 'en' ? 'active' : '' }}">EN</a>
                <a href="{{ url('/lang/km') }}" class="{{ app()->getLocale() === 'km' ? 'active' : '' }}">ខ្មែរ</a>
            </div>
        </div>

        <h3 class="text-center fw-normal mb-1">{{ __('messages.register') }}</h3>
        <p class="text-center text-muted small mb-4">{{ __('messages.book_rooms_manage_stays') }}</p>

        <form method="POST" action="{{ route('register') }}">
            @csrf

            <div class="mb-3">
                <input type="text"
                       name="name"
                       value="{{ old('name') }}"
                       placeholder="{{ __('messages.full_name') }}"
                       required
                       autofocus
                       class="form-control @error('name') is-invalid @enderror">
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <input type="email"
                       name="email"
                       value="{{ old('email') }}"
                       placeholder="{{ __('messages.email_address') }}"
                       required
                       class="form-control @error('email') is-invalid @enderror">
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <input type="password"
                       name="password"
                       placeholder="{{ __('messages.password_min_8_chars') }}"
                       required
                       class="form-control @error('password') is-invalid @enderror">
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <input type="password"
                       name="password_confirmation"
                       placeholder="{{ __('messages.confirm_password') }}"
                       required
                       class="form-control">
            </div>

            <button type="submit" class="btn btn-teal w-100 mb-3">{{ __('messages.create_account') }}</button>

            <div class="text-center small text-muted">
                {{ __('messages.already_have_account') }}
                <a href="{{ route('login') }}" class="text-dark fw-semibold text-decoration-none">{{ __('messages.login') }}</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>