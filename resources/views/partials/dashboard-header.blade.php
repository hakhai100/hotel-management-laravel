@php
    $hour = now()->hour;
    $initialGreeting = $hour < 12 ? 'Good Morning' : ($hour < 18 ? 'Good Afternoon' : 'Good Evening');
    $displayName = auth()->user()->name ?? 'User';
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <div class="text-muted small">
            Today is {{ now()->format('l, M. d, Y') }} &middot;
            <span data-live-clock class="fw-semibold text-success">{{ now()->format('h:i:s A') }}</span>
        </div>
        <h2 class="fw-bold mb-1 mt-1" data-live-greeting data-user-name="{{ $displayName }}">
            {{ $initialGreeting }}, {{ $displayName }}!
        </h2>
        @if(!empty($roleBadge))
            <span class="badge" style="background-color: #e6f7f5; color: #00796b;">{{ $roleBadge }}</span>
        @endif
    </div>
</div>