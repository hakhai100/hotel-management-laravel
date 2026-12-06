<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'HOTEL System')</title>
    <script>
        (function () {
            const storageKey = 'hotel_theme_mode';
            const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
            const savedMode = localStorage.getItem(storageKey) || 'system';
            const activeTheme = (savedMode === 'dark' || savedMode === 'light')
                ? savedMode
                : (mediaQuery.matches ? 'dark' : 'light');

            document.documentElement.setAttribute('data-theme', activeTheme);
            document.documentElement.setAttribute('data-theme-mode', savedMode);
            document.documentElement.setAttribute('data-bs-theme', activeTheme);
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23ffffff' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='12' cy='12' r='10'/%3E%3Cpath d='M2 12h20'/%3E%3Cpath d='M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Battambang:wght@400;700&display=swap" rel="stylesheet">
    <style>
        html[lang="km"] body {
            font-family: 'Battambang', system-ui, -apple-system, sans-serif;
        }
        .nav-link-custom i {
            font-size: 1.05rem;
            width: 20px;
            text-align: center;
            color: var(--hotel-teal-dark);
            flex-shrink: 0;
            transition: transform 0.15s ease, color 0.15s ease;
        }
        .nav-link-custom:hover i {
            transform: translateX(1px);
            color: var(--hotel-teal);
        }
        .nav-link-custom.active i {
            color: #ffffff;
        }
        html[data-theme="dark"] .nav-link-custom i {
            color: #5eead4;
        }
        html[data-theme="dark"] .nav-link-custom.active i {
            color: #ffffff;
        }
        :root {
            --hotel-teal: #009688;
            --hotel-teal-dark: #00796b;
            --hotel-green: #16a34a;
            --hotel-bg: #f4f6f9;
            --surface-bg: #ffffff;
            --surface-subtle: #f8fafc;
            --text-main: #0f172a;
            --text-muted-custom: #64748b;
            --border-soft: #e6ecf2;
            --sidebar-w: 245px;
        }
        html[data-theme="dark"] {
            --hotel-bg: #0b1120;
            --surface-bg: #111827;
            --surface-subtle: #1e293b;
            --text-main: #f1f5f9;
            --text-muted-custom: #94a3b8;
            --border-soft: #1e293b;
        }
        html, body {
            max-width: 100%;
            overflow-x: clip;
        }
        body {
            background-color: var(--hotel-bg);
            color: var(--text-main);
            font-family: system-ui, -apple-system, sans-serif;
            margin: 0;
            transition: background-color 0.2s ease, color 0.2s ease;
        }
        .wrapper {
            display: flex;
            min-height: 100vh;
            width: 100%;
            max-width: 100%;
            position: relative;
            align-items: flex-start;
        }

        /* Sticky Sidebar + Collapse Transition */
        .sidebar {
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            width: var(--sidebar-w);
            min-width: var(--sidebar-w);
            background: var(--surface-bg);
            border-right: 1px solid var(--border-soft);
            padding: 18px 16px;
            transition: width 0.25s ease, min-width 0.25s ease, padding 0.25s ease, transform 0.25s ease, background-color 0.2s ease;
            z-index: 1040;
            flex-shrink: 0;
        }
        .wrapper.sidebar-collapsed .sidebar {
            width: 0;
            min-width: 0;
            padding-left: 0;
            padding-right: 0;
            border-right-width: 0;
            overflow: hidden;
        }
        .brand-title {
            color: var(--hotel-teal);
            font-weight: 800;
            letter-spacing: 2px;
            font-size: 1.65rem;
            line-height: 1;
            white-space: nowrap;
            transition: opacity 0.2s ease, transform 0.2s ease;
        }
        .brand-title:hover {
            color: var(--hotel-teal-dark);
            transform: translateX(2px);
        }
        .nav-link-custom {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            border-radius: 8px;
            color: #374151;
            text-decoration: none;
            margin-bottom: 6px;
            font-size: 0.92rem;
            white-space: nowrap;
            transition: all 0.15s ease;
        }
        .nav-link-custom:hover {
            background-color: #f0fdfa;
            color: var(--hotel-teal-dark);
        }
        .nav-link-custom.active {
            background: linear-gradient(90deg, #009688, #10b981);
            color: #ffffff;
            font-weight: 500;
            box-shadow: 0 3px 10px rgba(0, 150, 136, 0.22);
        }

        /* Main & Sticky Topbar */
        .main-content {
            flex: 1 1 auto;
            min-width: 0;
            max-width: 100%;
            display: flex;
            flex-direction: column;
            overflow-x: clip;
        }
        .main-content > main {
            min-width: 0;
            max-width: 100%;
        }
        .topbar {
            background: var(--surface-bg);
            padding: 10px 22px;
            border-bottom: 1px solid var(--border-soft);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            position: sticky;
            top: 0;
            z-index: 1020;
            min-width: 0;
            backdrop-filter: blur(8px);
        }
        .toggle-btn {
            width: 38px;
            height: 38px;
            border-radius: 8px;
            border: 1px solid var(--border-soft);
            background: var(--surface-subtle);
            color: var(--text-main);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s ease;
            flex-shrink: 0;
        }
        .toggle-btn:hover {
            background: #e6f7f5;
            border-color: var(--hotel-teal);
            color: var(--hotel-teal-dark);
        }
        .search-pill {
            background-color: var(--hotel-teal);
            color: #fff;
            border: none;
            border-radius: 999px;
            padding: 7px 16px;
            width: 240px;
            max-width: 100%;
            font-size: 0.85rem;
            outline: none;
        }
        .search-pill::placeholder {
            color: rgba(255, 255, 255, 0.82);
        }
        .search-pill:focus {
            background-color: var(--hotel-teal-dark);
            box-shadow: 0 0 0 3px rgba(0, 150, 136, 0.18);
        }

        /* Notification Bell Button */
        .notif-bell-btn {
            width: 34px;
            height: 34px;
            border-radius: 999px;
            border: 1px solid var(--border-soft);
            background: var(--surface-subtle);
            color: var(--text-main);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            position: relative;
            transition: all 0.15s ease;
            flex-shrink: 0;
        }
        .notif-bell-btn:hover {
            border-color: var(--hotel-teal);
            color: var(--hotel-teal-dark);
            background: #e6f7f5;
        }

        /* Phone Preview Toggle Button */
        .phone-preview-btn {
            border: 1px solid #cbd5e1;
            background: var(--surface-subtle);
            color: var(--text-main);
            font-size: 0.74rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            transition: all 0.15s ease;
            flex-shrink: 0;
        }
        .phone-preview-btn:hover {
            border-color: var(--hotel-teal);
            color: var(--hotel-teal-dark);
        }
        .phone-preview-btn.active {
            background: var(--hotel-teal);
            border-color: var(--hotel-teal);
            color: #ffffff;
        }

        /* Topbar Dropdown Triggers (Language & Theme) */
        .topbar-dd-btn {
            border: 1px solid #cbd5e1;
            background: var(--surface-subtle);
            color: var(--text-main);
            font-size: 0.75rem;
            font-weight: 600;
            padding: 5px 10px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.15s ease;
            flex-shrink: 0;
        }
        .topbar-dd-btn:hover,
        .topbar-dd-btn:focus,
        .topbar-dd-btn.show {
            border-color: var(--hotel-teal);
            color: var(--hotel-teal-dark);
            background: #e6f7f5;
        }
        html[data-theme="dark"] .topbar-dd-btn:hover,
        html[data-theme="dark"] .topbar-dd-btn:focus,
        html[data-theme="dark"] .topbar-dd-btn.show {
            background: var(--surface-subtle);
            color: #5eead4;
        }
        .topbar-dd-item.active,
        .topbar-dd-item.active:hover,
        .topbar-dd-item.active:focus {
            background-color: var(--hotel-teal);
            color: #ffffff;
        }

        /* User Profile Pill & Dropdown */
        .profile-trigger {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 4px 10px 4px 5px;
            border-radius: 999px;
            border: 1px solid var(--border-soft);
            background: var(--surface-bg);
            cursor: pointer;
            transition: all 0.15s ease;
            flex-shrink: 0;
        }
        .profile-trigger:hover {
            border-color: var(--hotel-teal);
            background: var(--surface-subtle);
        }
        .avatar-circle {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--hotel-teal), var(--hotel-green));
            color: #ffffff;
            font-weight: 700;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .avatar-photo {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            object-fit: cover;
            border: 1.5px solid var(--hotel-teal);
            flex-shrink: 0;
        }
        .profile-meta {
            text-align: left;
            line-height: 1.15;
        }
        .profile-name {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-main);
        }
        .profile-role {
            font-size: 0.72rem;
            color: var(--hotel-teal-dark);
            font-weight: 500;
        }

        /* Soft Tinted Modern Stat Cards (គ្មាន Icon) */
        .stat-card {
            background: var(--surface-bg);
            border-radius: 14px;
            padding: 20px 22px;
            border: 1px solid var(--border-soft);
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
            min-width: 0;
            max-width: 100%;
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: "";
            position: absolute;
            left: 0;
            top: 14px;
            bottom: 14px;
            width: 4px;
            border-radius: 0 4px 4px 0;
            background: var(--hotel-teal);
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.06);
            border-color: #cbd5e1;
        }
        .stat-card.card-teal-soft {
            background: linear-gradient(135deg, var(--surface-bg) 55%, #f0fdfa 100%);
        }
        .stat-card.card-teal-soft::before {
            background: #0d9488;
        }
        .stat-card.card-success {
            background: linear-gradient(135deg, var(--surface-bg) 55%, #f0fdf4 100%);
        }
        .stat-card.card-success::before {
            background: #16a34a;
        }
        .stat-card.card-danger {
            background: linear-gradient(135deg, var(--surface-bg) 55%, #fef2f2 100%);
        }
        .stat-card.card-danger::before {
            background: #dc2626;
        }
        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #0f766e;
            line-height: 1.2;
        }
        .stat-label {
            font-size: 0.82rem;
            color: var(--text-muted-custom);
            font-weight: 500;
            margin-top: 6px;
        }

        .panel-card {
            background: var(--surface-bg);
            border-radius: 12px;
            padding: 22px 24px;
            border: 1px solid var(--border-soft);
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.03);
            min-width: 0;
            max-width: 100%;
        }
        .panel-title {
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--text-muted-custom);
            letter-spacing: 0.06em;
            margin-bottom: 16px;
        }
        .donut-wrapper {
            position: relative;
            max-width: 240px;
            margin: 0 auto;
        }
        .donut-center-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            pointer-events: none;
        }
        .donut-center-text .room-label {
            color: var(--hotel-green);
            font-weight: 700;
            font-size: 1.15rem;
        }
        .donut-center-text .room-count {
            color: var(--hotel-green);
            font-size: 1.4rem;
        }
        .badge-inactive {
            background-color: #0d9488;
            color: #fff;
            font-size: 0.7rem;
            padding: 4px 10px;
            border-radius: 4px;
        }
        .app-footer {
            background: var(--surface-bg);
            border-top: 1px solid var(--border-soft);
            padding: 12px 24px;
            font-size: 0.8rem;
            color: var(--text-muted-custom);
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }
        canvas {
            max-width: 100% !important;
        }

        /* Dark Mode Overrides */
        html[data-theme="dark"] .nav-link-custom {
            color: #cbd5e1;
        }
        html[data-theme="dark"] .nav-link-custom:hover {
            background-color: var(--surface-subtle);
            color: #5eead4;
        }
        html[data-theme="dark"] .nav-link-custom.active {
            color: #ffffff;
        }
        html[data-theme="dark"] .stat-card.card-teal-soft,
        html[data-theme="dark"] .stat-card.card-success,
        html[data-theme="dark"] .stat-card.card-danger {
            background: linear-gradient(135deg, #111827 55%, #1e293b 100%);
        }
        html[data-theme="dark"] .stat-number {
            color: #2dd4bf;
        }
        html[data-theme="dark"] .dropdown-menu {
            background-color: var(--surface-bg);
            border-color: var(--border-soft) !important;
        }
        html[data-theme="dark"] .dropdown-item {
            color: var(--text-main);
        }
        html[data-theme="dark"] .dropdown-item:hover {
            background-color: var(--surface-subtle);
        }
        html[data-theme="dark"] .table-light {
            --bs-table-bg: #1e293b;
            --bs-table-color: #e2e8f0;
        }
        html[data-theme="dark"] .form-control,
        html[data-theme="dark"] .form-select {
            background-color: var(--surface-subtle);
            border-color: #334155;
            color: var(--text-main);
        }

        /* Mobile Drawer Behavior */
        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.35);
            z-index: 1030;
        }
        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                top: 0;
                bottom: 0;
                left: 0;
                width: var(--sidebar-w);
                min-width: var(--sidebar-w);
                padding: 18px 16px;
                overflow-y: auto;
                transform: translateX(-100%);
            }
            .wrapper.sidebar-collapsed .sidebar {
                width: var(--sidebar-w);
                min-width: var(--sidebar-w);
                padding: 18px 16px;
            }
            .wrapper.sidebar-open .sidebar {
                transform: translateX(0);
            }
            .wrapper.sidebar-open .sidebar-backdrop {
                display: block;
            }
            .search-pill,
            .phone-preview-btn {
                display: none;
            }
            .topbar-dd-btn {
                padding: 4px 7px;
                font-size: 0.72rem;
            }
            .profile-meta {
                display: none;
            }
            .main-content > main {
                padding: 14px !important;
            }
            .panel-card {
                padding: 15px 16px;
            }
            .panel-card img {
                height: 190px !important;
            }
        }

        /* Simulated Phone Frame Preview on Desktop/Laptop */
        body.phone-preview {
            background-color: #0b1120;
            padding: 16px 12px;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: flex-start;
        }
        body.phone-preview .wrapper {
            display: block;
            width: 390px;
            max-width: 100%;
            height: 820px;
            max-height: calc(100vh - 32px);
            min-height: 560px;
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.55);
            border: 6px solid #1e293b;
            background: var(--hotel-bg);
            position: relative;
        }
        body.phone-preview .sidebar {
            position: absolute;
            top: 0;
            bottom: 0;
            left: 0;
            height: 100%;
            width: var(--sidebar-w);
            min-width: var(--sidebar-w);
            padding: 18px 16px;
            overflow-y: auto;
            transform: translateX(-100%);
            z-index: 1040;
        }
        body.phone-preview .wrapper.sidebar-collapsed .sidebar {
            width: var(--sidebar-w);
            min-width: var(--sidebar-w);
            padding: 18px 16px;
            border-right-width: 1px;
        }
        body.phone-preview .wrapper.sidebar-open .sidebar {
            transform: translateX(0);
        }
        body.phone-preview .sidebar-backdrop {
            display: none;
            position: absolute;
            inset: 0;
            z-index: 1030;
        }
        body.phone-preview .wrapper.sidebar-open .sidebar-backdrop {
            display: block;
        }
        body.phone-preview .main-content {
            width: 100%;
            height: 100%;
            overflow-y: auto;
            overflow-x: hidden;
        }
        body.phone-preview .topbar {
            padding: 8px 10px;
            gap: 6px;
        }
        body.phone-preview .toggle-btn {
            width: 34px;
            height: 34px;
        }
        body.phone-preview .search-pill,
        body.phone-preview .topbar .text-muted.small,
        body.phone-preview .profile-meta {
            display: none !important;
        }
        body.phone-preview .topbar-dd-btn {
            padding: 4px 7px;
            font-size: 0.7rem;
        }
        body.phone-preview .phone-preview-btn {
            padding: 4px 8px;
            font-size: 0.7rem;
        }
        body.phone-preview .profile-trigger {
            padding: 2px 6px 2px 3px;
            gap: 4px;
        }
        body.phone-preview .avatar-circle,
        body.phone-preview .avatar-photo {
            width: 28px;
            height: 28px;
            font-size: 0.75rem;
        }
        body.phone-preview .main-content > main {
            padding: 12px !important;
        }
        body.phone-preview .panel-card {
            padding: 14px;
        }
        body.phone-preview .row > [class*="col-"] {
            flex: 0 0 100% !important;
            max-width: 100% !important;
            width: 100% !important;
        }
        body.phone-preview .panel-card img {
            height: 190px !important;
        }
        body.phone-preview .table-responsive {
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch;
        }

        /* Print Styles for Reports */
        @media print {
            .sidebar,
            .sidebar-backdrop,
            .topbar,
            .app-footer,
            .btn,
            form {
                display: none !important;
            }

            html,
            body {
                background: #ffffff !important;
                color: #0f172a !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
            }

            .main-content,
            .main-content > main,
            .panel-card {
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
                box-shadow: none !important;
                border: none !important;
            }

            .table-responsive {
                overflow: visible !important;
            }

            table {
                width: 100% !important;
                font-size: 11px !important;
            }
        }
    </style>
</head>
<body>
@php
    $authUser = auth()->user();
    $userName = $authUser->name ?? 'Guest';
    $userRole = $authUser->role_name ?? 'User';
    $userEmail = $authUser->email ?? '';
    $userAvatarUrl = $authUser->avatar_url ?? null;
    $hotelBrandName = $hotelSetting->hotel_name ?? 'HOTEL Kingdom';
    $currentLocale = app()->getLocale();
    $initials = collect(explode(' ', trim($userName)))
        ->filter()
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->take(2)
        ->implode('');

    $isNavStaff = in_array($userRole, ['Admin', 'Cashier'], true);

    $bellCancelledCount = 0;
    $bellRecentCancelled = collect();
    $bellContactCount = 0;
    $bellRecentContacts = collect();
    $customerReplyCount = 0;
    $customerRecentReplies = collect();

    $contactRouteUrl = Route::has('hotel.contact')
        ? route('hotel.contact')
        : (Route::has('contact.index') ? route('contact.index') : route('bookings.index'));

    $contactModelClass = class_exists(\App\Models\ContactMessage::class)
        ? \App\Models\ContactMessage::class
        : (class_exists(\App\Models\Contact::class) ? \App\Models\Contact::class : null);

    $contactTableName = $contactModelClass
        ? (new $contactModelClass())->getTable()
        : (\Illuminate\Support\Facades\Schema::hasTable('contact_messages')
            ? 'contact_messages'
            : (\Illuminate\Support\Facades\Schema::hasTable('contacts') ? 'contacts' : null));

    $contactHasReadAt = false;
    if ($contactTableName && \Illuminate\Support\Facades\Schema::hasTable($contactTableName)) {
        $cols = \Illuminate\Support\Facades\Schema::getColumnListing($contactTableName);
        $contactHasReadAt = in_array('read_at', $cols, true);

        if ($isNavStaff) {
            $hasSeenCol = \Illuminate\Support\Facades\Schema::hasColumn('bookings', 'cancelled_seen_at');
            $cancelledQuery = \App\Models\Booking::with('room')->where('status', 'CANCELLED');
            if ($hasSeenCol) {
                $cancelledQuery->whereNull('cancelled_seen_at');
            }
            $bellCancelledCount = (clone $cancelledQuery)->count();
            $bellRecentCancelled = (clone $cancelledQuery)->latest('updated_at')->take(4)->get();

            $contactQuery = \Illuminate\Support\Facades\DB::table($contactTableName);
            if ($contactHasReadAt) {
                $contactQuery->whereNull('read_at');
            }
            $bellContactCount = (clone $contactQuery)->count();
            $bellRecentContacts = (clone $contactQuery)->latest('id')->take(4)->get();
        } elseif ($userRole === 'Customer' && $authUser) {
            $mineQuery = \Illuminate\Support\Facades\DB::table($contactTableName)->where(function ($q) use ($cols, $authUser) {
                $hasCond = false;
                if (in_array('user_id', $cols, true)) {
                    $q->where('user_id', $authUser->id);
                    $hasCond = true;
                }
                if (in_array('email', $cols, true) && !empty($authUser->email)) {
                    $hasCond ? $q->orWhere('email', $authUser->email) : $q->where('email', $authUser->email);
                    $hasCond = true;
                }
                if (in_array('guest_email', $cols, true) && !empty($authUser->email)) {
                    $hasCond ? $q->orWhere('guest_email', $authUser->email) : $q->where('guest_email', $authUser->email);
                    $hasCond = true;
                }
                if (!$hasCond) {
                    $q->whereRaw('1 = 0');
                }
            });

            $replyCol = collect(['reply', 'admin_reply', 'staff_reply', 'response', 'message_reply'])
                ->first(fn ($c) => in_array($c, $cols, true));

            if ($replyCol) {
                $repliedQuery = (clone $mineQuery)
                    ->whereNotNull($replyCol)
                    ->where($replyCol, '!=', '');

                $customerReplyCount = (clone $repliedQuery)->count();
                $customerRecentReplies = (clone $repliedQuery)->latest('id')->take(5)->get();
            } else {
                $customerReplyCount = (clone $mineQuery)->count();
                $customerRecentReplies = (clone $mineQuery)->latest('id')->take(5)->get();
            }
        }
    }

    $bellTotalBadge = $isNavStaff ? ($bellCancelledCount + $bellContactCount) : $customerReplyCount;
    $bellScopeKey = ($authUser->id ?? 'guest') . '_' . $userRole;
@endphp

<div class="wrapper" id="appWrapper">
    @include('partials.sidebar')
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="main-content">
        <header class="topbar">
            <div class="d-flex align-items-center gap-2 min-width-0">
                <button class="toggle-btn" id="sidebarToggleBtn" type="button" title="Toggle Menu" aria-label="Toggle Menu">
                    ☰
                </button>
                <span class="text-muted small d-none d-md-inline text-truncate">@yield('title', __('messages.dashboard'))</span>
            </div>

            <div class="d-flex align-items-center gap-1 gap-sm-2 flex-shrink-0">
                <form method="GET" action="{{ route('bookings.index') }}" class="d-none d-md-block" id="topbarSearchForm">
                    <input type="text"
                           name="search"
                           id="topbarSearchInput"
                           value="{{ request('search', '') }}"
                           class="search-pill"
                           placeholder="{{ __('messages.search_placeholder') }}"
                           autocomplete="off">
                </form>

                <button type="button"
                        class="phone-preview-btn"
                        id="phonePreviewToggleBtn"
                        title="Preview Phone Layout (390px)">
                    {{ __('messages.phone') }}
                </button>

                {{-- Language Dropdown List --}}
                @if(Route::has('lang.switch'))
                    <div class="dropdown">
                        <button type="button"
                                class="topbar-dd-btn dropdown-toggle"
                                id="langDropdownBtn"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                                title="Language">
                            <i class="bi bi-translate"></i>
                            <span>{{ $currentLocale === 'km' ? 'ខ្មែរ' : 'EN' }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2" aria-labelledby="langDropdownBtn" style="min-width: 140px;">
                            <li>
                                <a href="{{ route('lang.switch', 'en') }}"
                                   class="dropdown-item small py-2 d-flex justify-content-between align-items-center topbar-dd-item {{ $currentLocale === 'en' ? 'active' : '' }}">
                                    <span>English (EN)</span>
                                    @if($currentLocale === 'en') <i class="bi bi-check2"></i> @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('lang.switch', 'km') }}"
                                   class="dropdown-item small py-2 d-flex justify-content-between align-items-center topbar-dd-item {{ $currentLocale === 'km' ? 'active' : '' }}">
                                    <span>ខ្មែរ (KH)</span>
                                    @if($currentLocale === 'km') <i class="bi bi-check2"></i> @endif
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif

                {{-- Theme Dropdown List --}}
                <div class="dropdown">
                    <button type="button"
                            class="topbar-dd-btn dropdown-toggle"
                            id="themeDropdownBtn"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            title="Theme Mode">
                        <i class="bi bi-circle-half" id="themeCurrentIcon"></i>
                        <span id="themeCurrentLabel">{{ __('messages.system') }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2" aria-labelledby="themeDropdownBtn" style="min-width: 150px;">
                        <li>
                            <button type="button"
                                    class="dropdown-item small py-2 d-flex align-items-center gap-2 topbar-dd-item"
                                    data-theme-value="light">
                                <i class="bi bi-sun"></i>
                                <span>{{ __('messages.light') }}</span>
                            </button>
                        </li>
                        <li>
                            <button type="button"
                                    class="dropdown-item small py-2 d-flex align-items-center gap-2 topbar-dd-item"
                                    data-theme-value="dark">
                                <i class="bi bi-moon-stars"></i>
                                <span>{{ __('messages.dark') }}</span>
                            </button>
                        </li>
                        <li>
                            <button type="button"
                                    class="dropdown-item small py-2 d-flex align-items-center gap-2 topbar-dd-item"
                                    data-theme-value="system">
                                <i class="bi bi-display"></i>
                                <span>{{ __('messages.system') }}</span>
                            </button>
                        </li>
                    </ul>
                </div>

                @if($isNavStaff)
                    <div class="dropdown">
                        <button class="notif-bell-btn"
                                type="button"
                                id="notifBellBtn"
                                data-bs-toggle="dropdown"
                                data-bs-auto-close="outside"
                                aria-expanded="false"
                                data-bell-scope="{{ $bellScopeKey }}"
                                data-bell-count="{{ $bellTotalBadge }}"
                                title="{{ __('messages.cancelled_bookings_notice') }}"
                                aria-label="Notifications">
                            <i class="bi bi-bell-fill" style="font-size: 0.92rem;"></i>
                            @if($bellTotalBadge > 0)
                                <span id="notifBellBadge"
                                      class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                                      style="font-size: 0.62rem;">
                                    {{ $bellTotalBadge > 99 ? '99+' : $bellTotalBadge }}
                                </span>
                            @endif
                        </button>

                        <div class="dropdown-menu dropdown-menu-end shadow border-0 p-0 mt-2"
                             aria-labelledby="notifBellBtn"
                             style="width: 340px; border-radius: 12px; overflow: hidden;">
                            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom bg-light-subtle">
                                <span class="fw-bold small">{{ __('messages.cancelled_bookings_notice') }}</span>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge rounded-pill bg-warning text-dark" style="font-size: 0.7rem;">
                                        {{ $bellCancelledCount }}
                                    </span>
                                    @if($bellTotalBadge > 0 && Route::has('notifications.readAll'))
                                        <form method="POST" action="{{ route('notifications.readAll') }}" class="d-inline">
                                            @csrf
                                            <button type="submit"
                                                    class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold"
                                                    style="font-size: 0.72rem;">
                                                Mark all read
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>

                            <div style="max-height: 170px; overflow-y: auto;">
                                @forelse($bellRecentCancelled as $cBooking)
                                    <div class="d-flex justify-content-between align-items-start px-3 py-2 border-bottom small gap-2">
                                        <a href="{{ route('bookings.index', ['status' => 'CANCELLED', 'search' => $cBooking->booking_code]) }}"
                                           class="text-decoration-none flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="fw-semibold text-danger">{{ $cBooking->booking_code }}</span>
                                                <span class="text-muted" style="font-size: 0.7rem;">
                                                    {{ optional($cBooking->updated_at)->diffForHumans() }}
                                                </span>
                                            </div>
                                            <div class="text-dark">
                                                {{ $cBooking->guest_name }} &middot;
                                                <span class="text-muted">{{ $cBooking->room->room_number ?? '-' }}</span>
                                            </div>
                                            <div class="text-muted" style="font-size: 0.72rem;">
                                                {{ __('messages.status') }}: <strong class="text-danger">CANCELLED</strong>
                                            </div>
                                        </a>
                                        @if(Route::has('notifications.booking.read'))
                                            <form method="POST" action="{{ route('notifications.booking.read', $cBooking) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="btn btn-sm btn-outline-secondary py-0 px-2"
                                                        style="font-size: 0.68rem;">
                                                    Read
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @empty
                                    <div class="px-3 py-3 text-center text-muted small">
                                        {{ __('messages.no_bookings_found') }}
                                    </div>
                                @endforelse
                            </div>

                            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-top border-bottom bg-light-subtle">
                                <span class="fw-bold small">
                                    <i class="bi bi-chat-dots-fill text-primary me-1"></i>
                                    {{ __('messages.contact_hotel') }}
                                </span>
                                <span class="badge rounded-pill bg-primary" style="font-size: 0.7rem;">
                                    {{ $bellContactCount }}
                                </span>
                            </div>

                            <div style="max-height: 170px; overflow-y: auto;">
                                @forelse($bellRecentContacts as $msgRow)
                                    @php
                                        $senderName = $msgRow->name ?? ($msgRow->guest_name ?? 'Guest');
                                        $msgSubject = $msgRow->subject ?? ($msgRow->message ?? ($msgRow->body ?? ''));
                                        $msgTime = !empty($msgRow->created_at)
                                            ? \Carbon\Carbon::parse($msgRow->created_at)->diffForHumans()
                                            : '';
                                    @endphp
                                    <div class="d-flex justify-content-between align-items-start px-3 py-2 border-bottom small gap-2">
                                        <a href="{{ $contactRouteUrl }}"
                                           class="text-decoration-none flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="fw-semibold text-primary">{{ $senderName }}</span>
                                                @if($msgTime !== '')
                                                    <span class="text-muted" style="font-size: 0.7rem;">{{ $msgTime }}</span>
                                                @endif
                                            </div>
                                            <div class="text-muted text-truncate" style="font-size: 0.75rem;">
                                                {{ \Illuminate\Support\Str::limit((string) $msgSubject, 60) }}
                                            </div>
                                        </a>
                                        @if($contactHasReadAt && Route::has('notifications.contact.read'))
                                            <form method="POST" action="{{ route('notifications.contact.read', $msgRow->id) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="btn btn-sm btn-outline-secondary py-0 px-2"
                                                        style="font-size: 0.68rem;">
                                                    Read
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @empty
                                    <div class="px-3 py-3 text-center text-muted small">
                                        {{ __('messages.no_bookings_found') }}
                                    </div>
                                @endforelse
                            </div>

                            <div class="p-2 bg-light-subtle d-flex gap-2 border-top">
                                <a href="{{ route('bookings.index', ['status' => 'CANCELLED']) }}"
                                   class="btn btn-sm btn-success flex-fill rounded-3">
                                    {{ __('messages.view_cancelled') }} ({{ $bellCancelledCount }})
                                </a>
                                <a href="{{ $contactRouteUrl }}"
                                   class="btn btn-sm btn-outline-primary flex-fill rounded-3">
                                    {{ __('messages.contact_hotel') }} ({{ $bellContactCount }})
                                </a>
                            </div>
                        </div>
                    </div>
                @elseif($userRole === 'Customer')
                    <div class="dropdown">
                        <button class="notif-bell-btn"
                                type="button"
                                id="customerNotifBellBtn"
                                data-bs-toggle="dropdown"
                                data-bs-auto-close="outside"
                                aria-expanded="false"
                                data-bell-scope="{{ $bellScopeKey }}"
                                data-bell-count="{{ $bellTotalBadge }}"
                                title="{{ __('messages.contact_hotel') }}"
                                aria-label="Notifications">
                            <i class="bi bi-bell-fill" style="font-size: 0.92rem;"></i>
                            @if($customerReplyCount > 0)
                                <span id="notifBellBadge"
                                      class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                                      style="font-size: 0.62rem;">
                                    {{ $customerReplyCount > 99 ? '99+' : $customerReplyCount }}
                                </span>
                            @endif
                        </button>

                        <div class="dropdown-menu dropdown-menu-end shadow border-0 p-0 mt-2"
                             aria-labelledby="customerNotifBellBtn"
                             style="width: 320px; border-radius: 12px; overflow: hidden;">
                            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom bg-light-subtle">
                                <span class="fw-bold small">
                                    <i class="bi bi-chat-dots-fill text-success me-1"></i>
                                    {{ __('messages.contact_hotel') }}
                                </span>
                                <span class="badge rounded-pill bg-success" style="font-size: 0.7rem;">
                                    {{ $customerReplyCount }}
                                </span>
                            </div>

                            <div style="max-height: 260px; overflow-y: auto;">
                                @forelse($customerRecentReplies as $cMsg)
                                    @php
                                        $msgTitle = $cMsg->subject ?? ($cMsg->name ?? 'Message');
                                        $replyText = $cMsg->reply
                                            ?? ($cMsg->admin_reply
                                            ?? ($cMsg->staff_reply
                                            ?? ($cMsg->response
                                            ?? ($cMsg->message ?? ''))));
                                        $msgTime = !empty($cMsg->updated_at)
                                            ? \Carbon\Carbon::parse($cMsg->updated_at)->diffForHumans()
                                            : (!empty($cMsg->created_at) ? \Carbon\Carbon::parse($cMsg->created_at)->diffForHumans() : '');
                                    @endphp
                                    <a href="{{ $contactRouteUrl }}"
                                       class="dropdown-item px-3 py-2 border-bottom small text-wrap">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fw-semibold text-success">{{ \Illuminate\Support\Str::limit((string) $msgTitle, 35) }}</span>
                                            @if($msgTime !== '')
                                                <span class="text-muted" style="font-size: 0.7rem;">{{ $msgTime }}</span>
                                            @endif
                                        </div>
                                        <div class="text-dark text-truncate" style="font-size: 0.76rem;">
                                            {{ \Illuminate\Support\Str::limit((string) $replyText, 70) }}
                                        </div>
                                    </a>
                                @empty
                                    <div class="px-3 py-4 text-center text-muted small">
                                        {{ __('messages.no_bookings_found') }}
                                    </div>
                                @endforelse
                            </div>

                            <div class="p-2 bg-light-subtle text-center border-top">
                                <a href="{{ $contactRouteUrl }}"
                                   class="btn btn-sm btn-success w-100 rounded-3">
                                    {{ __('messages.contact_hotel') }} ({{ $customerReplyCount }})
                                </a>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="dropdown">
                    <button class="profile-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        @if($userAvatarUrl)
                            <img src="{{ $userAvatarUrl }}" alt="{{ $userName }}" class="avatar-photo">
                        @else
                            <div class="avatar-circle">{{ $initials ?: 'U' }}</div>
                        @endif
                        <div class="profile-meta">
                            <div class="profile-name">{{ $userName }}</div>
                            <div class="profile-role">{{ $userRole }}</div>
                        </div>
                        <span class="text-muted small">▾</span>
                    </button>

                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2" style="min-width: 225px;">
                        <li class="px-3 py-2 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                @if($userAvatarUrl)
                                    <img src="{{ $userAvatarUrl }}" alt="{{ $userName }}" class="avatar-photo">
                                @else
                                    <div class="avatar-circle">{{ $initials ?: 'U' }}</div>
                                @endif
                                <div class="min-width-0">
                                    <div class="fw-semibold small text-truncate">{{ $userName }}</div>
                                    @if($userEmail)
                                        <div class="text-muted text-truncate" style="font-size: 0.75rem;">{{ $userEmail }}</div>
                                    @endif
                                </div>
                            </div>
                            <span class="badge mt-2" style="background-color: #e6f7f5; color: #00796b;">{{ $userRole }}</span>
                        </li>
                        <li>
                            <a class="dropdown-item small py-2" href="{{ route('profile.show') }}">
                                {{ __('messages.profile_details') }}
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item small py-2" href="{{ route('bookings.index') }}">
                                {{ $userRole === 'Customer' ? __('messages.my_booking') : __('messages.manage_bookings') }}
                            </a>
                        </li>
                        @if($authUser)
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item small py-2 text-danger fw-medium">
                                        {{ __('messages.logout') }}
                                    </button>
                                </form>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>
        </header>

        <main class="p-4 flex-grow-1">
            @yield('content')
        </main>

        <footer class="app-footer">
            <div>
                &copy; {{ date('Y') }} <strong>{{ $hotelBrandName }}</strong>. All rights reserved.
            </div>
            <div>
                {{ $userRole }} Portal &middot; Hotel Management System
            </div>
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    (function () {
        const wrapper = document.getElementById('appWrapper');
        const toggleBtn = document.getElementById('sidebarToggleBtn');
        const backdrop = document.getElementById('sidebarBackdrop');
        const phoneBtn = document.getElementById('phonePreviewToggleBtn');
        const phoneStorageKey = 'hotel_phone_preview';
        const phoneLabelText = @json(__('messages.phone'));
        const desktopLabelText = @json(__('messages.desktop'));

        /* Ring Bell Badge Clear on Click (re-shows when new items increase count) */
        const bellBtn = document.getElementById('notifBellBtn') || document.getElementById('customerNotifBellBtn');
        const bellBadge = document.getElementById('notifBellBadge');
        if (bellBtn) {
            const bellScope = bellBtn.getAttribute('data-bell-scope') || 'default';
            const bellCount = Number(bellBtn.getAttribute('data-bell-count') || '0');
            const bellStorageKey = 'hotel_bell_seen_count_' + bellScope;

            let seenCount = 0;
            try {
                seenCount = Number(localStorage.getItem(bellStorageKey) || '0');
            } catch (e) {}

            if (bellBadge && bellCount > 0 && seenCount >= bellCount) {
                bellBadge.classList.add('d-none');
            }

            bellBtn.addEventListener('click', function () {
                if (bellBadge) {
                    bellBadge.classList.add('d-none');
                }
                try {
                    localStorage.setItem(bellStorageKey, String(bellCount));
                } catch (e) {}
            });
        }

        function isMobile() {
            return window.innerWidth <= 768 || document.body.classList.contains('phone-preview');
        }

        function setPhonePreview(enabled) {
            document.body.classList.toggle('phone-preview', enabled);
            if (phoneBtn) {
                phoneBtn.classList.toggle('active', enabled);
                phoneBtn.textContent = enabled ? desktopLabelText : phoneLabelText;
            }
            if (wrapper && !enabled) {
                wrapper.classList.remove('sidebar-open');
            }
            try {
                localStorage.setItem(phoneStorageKey, enabled ? '1' : '0');
            } catch (e) {}
        }

        if (phoneBtn) {
            let savedPhone = false;
            try {
                savedPhone = localStorage.getItem(phoneStorageKey) === '1';
            } catch (e) {}
            if (savedPhone && window.innerWidth > 768) {
                setPhonePreview(true);
            }

            phoneBtn.addEventListener('click', function () {
                setPhonePreview(!document.body.classList.contains('phone-preview'));
            });
        }

        if (toggleBtn && wrapper) {
            toggleBtn.addEventListener('click', function () {
                if (isMobile()) {
                    wrapper.classList.toggle('sidebar-open');
                } else {
                    wrapper.classList.toggle('sidebar-collapsed');
                }
            });
        }

        if (backdrop && wrapper) {
            backdrop.addEventListener('click', function () {
                wrapper.classList.remove('sidebar-open');
            });
        }

        /* Live Topbar Search */
        const topbarSearchInput = document.getElementById('topbarSearchInput');
        const topbarSearchForm = document.getElementById('topbarSearchForm');
        const isBookingsPage = @json(request()->routeIs('bookings.*'));

        if (topbarSearchInput && topbarSearchForm) {
            const pageSearchInput = document.querySelector('form[action="{{ route('bookings.index') }}"] input[name="search"]:not(#topbarSearchInput)');

            function filterBookingsRowsLive(queryStr) {
                const tableBody = document.querySelector('.panel-card table tbody');
                if (!tableBody) return;

                const q = queryStr.trim().toLowerCase();
                const rows = Array.from(tableBody.querySelectorAll('tr')).filter(
                    tr => !tr.classList.contains('live-search-empty-row')
                );

                let visibleCount = 0;
                rows.forEach(tr => {
                    if (tr.cells.length === 1 && tr.cells[0].hasAttribute('colspan')) {
                        return;
                    }
                    const text = tr.textContent.toLowerCase();
                    const match = q === '' || text.includes(q);
                    tr.style.display = match ? '' : 'none';
                    if (match) visibleCount++;
                });

                let emptyRow = tableBody.querySelector('tr.live-search-empty-row');
                if (visibleCount === 0 && q !== '') {
                    if (!emptyRow) {
                        emptyRow = document.createElement('tr');
                        emptyRow.className = 'live-search-empty-row';
                        const colCount = (rows[0] && rows[0].cells.length) || 10;
                        emptyRow.innerHTML = `<td colspan="${colCount}" class="text-center text-muted py-3">No matching booking, guest, or room found for "${queryStr.replace(/</g, '&lt;')}"</td>`;
                        tableBody.appendChild(emptyRow);
                    } else {
                        emptyRow.style.display = '';
                    }
                } else if (emptyRow) {
                    emptyRow.style.display = 'none';
                }
            }

            topbarSearchInput.addEventListener('input', function () {
                if (pageSearchInput) {
                    pageSearchInput.value = this.value;
                }
                if (isBookingsPage) {
                    filterBookingsRowsLive(this.value);
                }
            });

            topbarSearchInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    topbarSearchForm.submit();
                } else if (e.key === 'Escape') {
                    this.value = '';
                    if (pageSearchInput) pageSearchInput.value = '';
                    if (isBookingsPage) filterBookingsRowsLive('');
                }
            });
        }

        const storageKey = 'hotel_theme_mode';
        const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
        const buttons = document.querySelectorAll('[data-theme-value]');
        const themeCurrentIcon = document.getElementById('themeCurrentIcon');
        const themeCurrentLabel = document.getElementById('themeCurrentLabel');
        const themeLabels = {
            light: @json(__('messages.light')),
            dark: @json(__('messages.dark')),
            system: @json(__('messages.system')),
        };
        const themeIcons = {
            light: 'bi-sun',
            dark: 'bi-moon-stars',
            system: 'bi-display',
        };

        function resolveTheme(mode) {
            if (mode === 'dark' || mode === 'light') {
                return mode;
            }
            return mediaQuery.matches ? 'dark' : 'light';
        }

        function syncButtons(mode) {
            buttons.forEach(btn => {
                btn.classList.toggle('active', btn.getAttribute('data-theme-value') === mode);
            });
            if (themeCurrentLabel) {
                themeCurrentLabel.textContent = themeLabels[mode] || themeLabels.system;
            }
            if (themeCurrentIcon) {
                themeCurrentIcon.className = 'bi ' + (themeIcons[mode] || themeIcons.system);
            }
        }

        function setThemeMode(mode) {
            localStorage.setItem(storageKey, mode);
            const activeTheme = resolveTheme(mode);
            document.documentElement.setAttribute('data-theme', activeTheme);
            document.documentElement.setAttribute('data-theme-mode', mode);
            document.documentElement.setAttribute('data-bs-theme', activeTheme);
            syncButtons(mode);
            window.dispatchEvent(new CustomEvent('hotel-theme-changed', { detail: { mode, activeTheme } }));
        }

        const currentMode = localStorage.getItem(storageKey) || 'system';
        syncButtons(currentMode);

        buttons.forEach(btn => {
            btn.addEventListener('click', () => setThemeMode(btn.getAttribute('data-theme-value')));
        });

        mediaQuery.addEventListener('change', () => {
            if ((localStorage.getItem(storageKey) || 'system') === 'system') {
                setThemeMode('system');
            }
        });
    })();
</script>
@stack('scripts')
</body>
</html>