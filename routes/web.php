<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingExtraChargeController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FrontDeskController;
use App\Http\Controllers\HotelContactController;
use App\Http\Controllers\HotelGalleryController;
use App\Http\Controllers\HotelReviewController;
use App\Http\Controllers\HotelSettingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\UserManagementController;
use App\Models\Booking;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;

Route::get('/', function () {
    if (!auth()->check()) {
        return redirect()->route('login');
    }

    return redirect()->route(match (auth()->user()->role_name) {
        'Admin' => 'admin.dashboard',
        'Cashier' => 'cashier.dashboard',
        'Customer' => 'customer.dashboard',
        default => 'customer.dashboard',
    });
});

Route::get('/lang/{locale}', function ($locale) {
    if (in_array($locale, ['en', 'km'])) {
        Session::put('locale', $locale);
    }
    return redirect()->back();
})->name('lang.switch');

Auth::routes();

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);

    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [ForgotPasswordController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/home', fn () => redirect('/'))->name('home');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Dashboards តាម Role
    Route::get('/admin/dashboard', [DashboardController::class, 'admin'])
        ->middleware('role:Admin')
        ->name('admin.dashboard');

    Route::get('/cashier/dashboard', [DashboardController::class, 'cashier'])
        ->middleware('role:Cashier')
        ->name('cashier.dashboard');

    Route::get('/customer/dashboard', [DashboardController::class, 'customer'])
        ->middleware('role:Customer')
        ->name('customer.dashboard');

    // Booking, Payment & Profile: ចូលបានទាំង Admin, Cashier, និង Customer
    Route::middleware('role:Admin,Cashier,Customer')->group(function () {
        Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
        Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::post('/bookings/{booking}/payments', [PaymentController::class, 'store'])->name('bookings.payments.store');
        Route::get('/bookings/{booking}/receipt', [BookingController::class, 'receipt'])->name('bookings.receipt');
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    });

    // Booking Status, Quick Check-in/Check-out, Extra Charges, Rooms, Customers, Expenses & Reports: Admin និង Cashier
    Route::middleware('role:Admin,Cashier')->group(function () {
        Route::patch('/bookings/{booking}/status', [BookingController::class, 'updateStatus'])
            ->name('bookings.updateStatus');
        Route::patch('/bookings/{booking}/quick/{action}', [BookingController::class, 'quickStatus'])
            ->name('bookings.quickStatus');

        Route::post('/bookings/{booking}/extra-charges', [BookingExtraChargeController::class, 'store'])
            ->name('bookings.extra-charges.store');
        Route::delete('/bookings/{booking}/extra-charges/{extraCharge}', [BookingExtraChargeController::class, 'destroy'])
            ->name('bookings.extra-charges.destroy');

        Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
        Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
        Route::get('/rooms/{room}', [RoomController::class, 'show'])->name('rooms.show');
        Route::put('/rooms/{room}', [RoomController::class, 'update'])->name('rooms.update');
        Route::patch('/rooms/{room}/status', [RoomController::class, 'updateStatus'])->name('rooms.updateStatus');
        Route::delete('/rooms/{room}', [RoomController::class, 'destroy'])->name('rooms.destroy');

        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');

        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

        // Mark as Read in Database for Cancelled Bookings & Contact Messages
        Route::post('/notifications/bookings/{booking}/read', function (Booking $booking) {
            if (Schema::hasColumn('bookings', 'cancelled_seen_at')) {
                $booking->update(['cancelled_seen_at' => now()]);
            }
            return back();
        })->name('notifications.booking.read');

        Route::post('/notifications/contacts/{id}/read', function (int $id) {
            $contactTable = Schema::hasTable('contact_messages')
                ? 'contact_messages'
                : (Schema::hasTable('contacts') ? 'contacts' : null);

            if ($contactTable && Schema::hasColumn($contactTable, 'read_at')) {
                DB::table($contactTable)
                    ->where('id', $id)
                    ->update(['read_at' => now()]);
            }
            return back();
        })->name('notifications.contact.read');

        Route::post('/notifications/read-all', function () {
            if (Schema::hasColumn('bookings', 'cancelled_seen_at')) {
                Booking::where('status', 'CANCELLED')
                    ->whereNull('cancelled_seen_at')
                    ->update(['cancelled_seen_at' => now()]);
            }

            $contactTable = Schema::hasTable('contact_messages')
                ? 'contact_messages'
                : (Schema::hasTable('contacts') ? 'contacts' : null);

            if ($contactTable && Schema::hasColumn($contactTable, 'read_at')) {
                DB::table($contactTable)
                    ->whereNull('read_at')
                    ->update(['read_at' => now()]);
            }
            return back();
        })->name('notifications.readAll');
    });

    // User Management & Hotel Settings: សម្រាប់ Admin តែមួយគត់
    Route::middleware('role:Admin')->group(function () {
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::get('/users/{user}', [UserManagementController::class, 'show'])->name('users.show');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/role', [UserManagementController::class, 'updateRole'])->name('users.updateRole');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');

        Route::prefix('admin')->group(function () {
            Route::get('/settings', [HotelSettingController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [HotelSettingController::class, 'update'])->name('settings.update');

        });
        Route::delete('/bookings/{booking}', [BookingController::class, 'destroy'])
        ->name('bookings.destroy');
    });

    Route::get('/front-desk', [FrontDeskController::class, 'index'])->name('frontdesk.index');
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

    Route::post('/hotel-reviews', [HotelReviewController::class, 'store'])->name('reviews.store');
    Route::get('/hotel-reviews', [HotelReviewController::class, 'index'])->name('reviews.index');
    Route::patch('/reviews/{review}/toggle-read', [HotelReviewController::class, 'toggleRead'])->name('reviews.toggleRead');

    Route::patch('/hotel-settings/location', [HotelSettingController::class, 'updateLocation'])->name('settings.location.update');
    Route::delete('/hotel-settings/location', [HotelSettingController::class, 'clearLocation'])->name('settings.location.clear');

    Route::get('/contact', [HotelContactController::class, 'index'])->name('hotel.contact');
    Route::post('/contact/message', [HotelContactController::class, 'sendMessage'])->name('hotel.contact.send');
    Route::post('/contact/messages/{contactMessage}/reply', [HotelContactController::class, 'replyMessage'])->name('hotel.contact.reply');
    Route::patch('/contact/messages/{contactMessage}/toggle-read', [HotelContactController::class, 'markRead'])->name('hotel.contact.markRead');
    Route::delete('/contact/messages/{contactMessage}', [HotelContactController::class, 'destroyMessage'])->name('hotel.contact.destroy');
    Route::patch('/contact/links', [HotelContactController::class, 'updateLinks'])->name('hotel.contact.updateLinks');

    Route::post('/gallery/upload', [HotelGalleryController::class, 'store'])->name('gallery.store');
    Route::delete('/gallery/{galleryImage}', [HotelGalleryController::class, 'destroy'])->name('gallery.destroy');
    Route::middleware(['auth'])->group(function () {
    Route::get('/housekeeping', [\App\Http\Controllers\HousekeepingController::class, 'index'])
        ->name('housekeeping.index');
    });
    
});