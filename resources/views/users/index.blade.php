@extends('layouts.hotel')

@section('title', __('messages.user_management') . ' - HOTEL System')

@section('content')
    @php
        $roleOptions = [
            'Customer' => __('messages.role_customer'),
            'Cashier' => __('messages.role_cashier'),
            'Admin' => __('messages.role_admin'),
        ];
    @endphp

    <h3 class="fw-normal mb-3">{{ __('messages.user_management') }}</h3>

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
        <h6 class="panel-title">{{ __('messages.create_user') }}</h6>
        <form method="POST" action="{{ route('users.store') }}" class="row g-3">
            @csrf
            <div class="col-md-3">
                <input type="text" name="name" value="{{ old('name') }}" placeholder="{{ __('messages.full_name') }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <input type="email" name="email" value="{{ old('email') }}" placeholder="{{ __('messages.email_address') }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <input type="password" name="password" placeholder="{{ __('messages.password_min_8') }}" class="form-control" required>
            </div>
            <div class="col-md-2">
                <select name="role_name" class="form-select" required>
                    @foreach($roleOptions as $rVal => $rLabel)
                        <option value="{{ $rVal }}" @selected(old('role_name') === $rVal)>{{ $rLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-success w-100">{{ __('messages.save') }}</button>
            </div>
        </form>
    </div>

    <div class="panel-card">
        <h6 class="panel-title">{{ __('messages.all_users') }}</h6>
        <div class="table-responsive">
            <table class="table align-middle small mb-0">
                <thead class="text-muted">
                    <tr>
                        <th>{{ __('messages.id') }}</th>
                        <th>{{ __('messages.name') }}</th>
                        <th>{{ __('messages.email') }}</th>
                        <th>{{ __('messages.role') }}</th>
                        <th class="text-end">{{ __('messages.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $u)
                        <tr>
                            <td>{{ $u->id }}</td>
                            <td>{{ $u->name }}</td>
                            <td>{{ $u->email }}</td>
                            <td><span class="badge-inactive">{{ $roleOptions[$u->role_name] ?? $u->role_name }}</span></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('users.show', $u) }}" class="btn btn-sm btn-outline-secondary">
                                        {{ __('messages.detail') }}
                                    </a>

                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editUserModal-{{ $u->id }}">
                                        {{ __('messages.edit') }}
                                    </button>

                                    @if(auth()->id() !== $u->id)
                                        <form method="POST"
                                              action="{{ route('users.destroy', $u) }}"
                                              onsubmit="return confirm(@json(__('messages.confirm_delete_user', ['name' => $u->name])));">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                {{ __('messages.delete') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        {{-- Edit Modal --}}
                        <div class="modal fade" id="editUserModal-{{ $u->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form method="POST" action="{{ route('users.update', $u) }}">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header">
                                            <h5 class="modal-title">{{ __('messages.edit_user_title', ['name' => $u->name]) }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body text-start">
                                            <div class="mb-3">
                                                <label class="form-label small">{{ __('messages.full_name') }}</label>
                                                <input type="text" name="name" value="{{ $u->name }}" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small">{{ __('messages.email_address') }}</label>
                                                <input type="email" name="email" value="{{ $u->email }}" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small">{{ __('messages.new_password_hint') }}</label>
                                                <input type="password" name="password" placeholder="{{ __('messages.min_8_chars') }}" class="form-control">
                                            </div>
                                            <div class="mb-0">
                                                <label class="form-label small">{{ __('messages.role') }}</label>
                                                <select name="role_name" class="form-select" required>
                                                    @foreach($roleOptions as $rVal => $rLabel)
                                                        <option value="{{ $rVal }}" @selected($u->role_name === $rVal)>{{ $rLabel }}</option>
                                                    @endforeach
                                                </select>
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
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection