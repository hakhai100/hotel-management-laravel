<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - HOTEL Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23ffffff' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='12' cy='12' r='10'/%3E%3Cpath d='M2 12h20'/%3E%3Cpath d='M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z'/%3E%3C/svg%3E">
    <style>
        body { background: #f3f5f7; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .box { width: 100%; max-width: 440px; background: #fff; border-radius: 10px; padding: 32px; box-shadow: 0 10px 28px rgba(0,0,0,0.08); }
        .btn-teal { background: #009688; border-color: #009688; color: #fff; }
        .btn-teal:hover { background: #00796b; border-color: #00796b; color: #fff; }
    </style>
</head>
<body>
<div class="box">
    <h4 class="fw-semibold mb-1 text-center" style="color: #00796b;">Reset Password</h4>
    <p class="text-muted small text-center mb-4">Set a new password for your account</p>

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="mb-3">
            <input type="email" name="email" value="{{ old('email', $email) }}" placeholder="Email address" class="form-control @error('email') is-invalid @enderror" required>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <input type="password" name="password" placeholder="New Password (min 8 chars)" class="form-control @error('password') is-invalid @enderror" required>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <input type="password" name="password_confirmation" placeholder="Confirm New Password" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-teal w-100">Update Password</button>
    </form>
</div>
</body>
</html>