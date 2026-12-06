@extends('layouts.hotel')

@section('title', __('messages.customers') . ' - HOTEL System')

@section('content')
    <h3 class="fw-normal mb-3">{{ __('messages.customers') }}</h3>

    <div class="panel-card">
        <div class="table-responsive">
            <table class="table align-middle small mb-0">
                <thead class="text-muted">
                    <tr>
                        <th>{{ __('messages.id') }}</th>
                        <th>{{ __('messages.name') }}</th>
                        <th>{{ __('messages.email') }}</th>
                        <th>{{ __('messages.role') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        <tr>
                            <td>{{ $customer->id }}</td>
                            <td>{{ $customer->name }}</td>
                            <td>{{ $customer->email }}</td>
                            <td>{{ $customer->role_name }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-3">{{ __('messages.no_customers_found') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection