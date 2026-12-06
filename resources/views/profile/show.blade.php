@extends('layouts.hotel')

@section('title', __('messages.my_profile') . ' - HOTEL System')

@section('content')
    @php
        $roleLabels = [
            'Customer' => __('messages.role_customer'),
            'Cashier' => __('messages.role_cashier'),
            'Admin' => __('messages.role_admin'),
        ];
        $displayRole = $roleLabels[$user->role_name] ?? $user->role_name;
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-normal mb-0">{{ __('messages.profile_details') }}</h3>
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

    @php
        $initials = collect(explode(' ', trim($user->name)))
            ->filter()
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->take(2)
            ->implode('');
    @endphp

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="panel-card text-center">
                <div class="d-flex justify-content-center mb-3">
                    @if($user->avatar_url)
                        <img src="{{ $user->avatar_url }}"
                             alt="{{ $user->name }}"
                             style="width: 112px; height: 112px; object-fit: cover; border-radius: 50%; border: 3px solid #009688;">
                    @else
                        <div class="avatar-circle" style="width: 112px; height: 112px; font-size: 2.2rem;">
                            {{ $initials ?: 'U' }}
                        </div>
                    @endif
                </div>

                <h5 class="fw-bold mb-1">{{ $user->name }}</h5>
                <div class="text-muted small mb-2">{{ $user->email }}</div>
                <span class="badge px-3 py-1" style="background-color: #e6f7f5; color: #00796b;">
                    {{ $displayRole }}
                </span>

                <hr class="my-4">

                <div class="text-start small">
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">{{ __('messages.user_id') }}</span>
                        <span class="fw-semibold">#{{ $user->id }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">{{ __('messages.role') }}</span>
                        <span class="fw-semibold">{{ $displayRole }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">{{ __('messages.joined') }}</span>
                        <span class="fw-semibold">{{ optional($user->created_at)->format('Y-m-d') ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="panel-card">
                <h6 class="panel-title">{{ __('messages.update_profile_photo') }}</h6>

                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="row g-3">
                    @csrf
                    @method('PUT')

                    <div class="col-md-6">
                        <label class="form-label small">{{ __('messages.full_name') }}</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small">{{ __('messages.email_address') }}</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label small">{{ __('messages.profile_photo_hint') }}</label>
                        <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="form-control">
                        @if($user->avatar_url)
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_avatar" value="1" id="removeAvatarCheck">
                                <label class="form-check-label small text-danger" for="removeAvatarCheck">
                                    {{ __('messages.remove_current_photo') }}
                                </label>
                            </div>
                        @endif
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small">{{ __('messages.new_password_optional') }}</label>
                        <input type="password" name="password" class="form-control" placeholder="{{ __('messages.leave_blank_keep_current') }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small">{{ __('messages.confirm_new_password') }}</label>
                        <input type="password" name="password_confirmation" class="form-control" placeholder="{{ __('messages.repeat_new_password') }}">
                    </div>

                    <div class="col-12 d-flex justify-content-end pt-2">
                        <button type="submit" class="btn btn-success px-4">{{ __('messages.save_profile') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection