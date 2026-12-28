<?php

use App\Http\Controllers\Customer\CustomerAddressController;
use App\Http\Controllers\Customer\CustomerBalanceController;
use App\Http\Controllers\Customer\CustomerBookingController;
use App\Http\Controllers\Customer\CustomerBookingsController;
use App\Http\Controllers\Customer\CustomerDepositController;
use App\Http\Controllers\Customer\CustomerHomeController;
use App\Http\Controllers\Customer\CustomerLoginController;
use App\Http\Controllers\Customer\CustomerNotificationController;
use App\Http\Controllers\Customer\CustomerPasswordResetController;
use App\Http\Controllers\Customer\CustomerPlaceController;
use App\Http\Controllers\Customer\CustomerProfileController;
use App\Http\Controllers\Customer\CustomerRegistrationController;
use App\Http\Controllers\Customer\CustomerServiceController;
use App\Http\Controllers\Customer\CustomerSupportController;
use App\Http\Controllers\Customer\CustomerVerificationController;
use App\Http\Middleware\EnsureUserIsCustomer;
use App\Http\Middleware\HoldBookingUntilSignedIn;
use App\Http\Middleware\RedirectIfCustomer;
use App\Services\CustomerPortalPreview as Preview;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer Web Portal
|--------------------------------------------------------------------------
|
| Everything runs on real controllers except booking chat (Firestore) and the
| profile's notification preferences, which still use sample data from
| CustomerPortalPreview; their POST routes are stubs that only redirect. Replace
| those closures with controller actions (keeping the route names) and drop the
| preview class. Every customer.* view gets the signed-in `$customer` from a view
| composer in AppServiceProvider (null for guests).
|
*/

Route::name('customer.')->group(function () {
    // Browse (guests allowed)
    Route::get('/', CustomerHomeController::class)->name('home');
    Route::get('/search/suggestions', [CustomerServiceController::class, 'suggestions'])->middleware('throttle:120,1')->name('search.suggestions');
    Route::get('/services', [CustomerServiceController::class, 'index'])->name('services.index');
    Route::get('/services/{category}', [CustomerServiceController::class, 'show'])->name('services.show');

    // Book a service: guests log in first, then come back to the form
    Route::middleware([HoldBookingUntilSignedIn::class, EnsureUserIsCustomer::class])->group(function () {
        Route::get('/book/{service}', [CustomerBookingController::class, 'create'])->name('booking.create');
        Route::post('/book/{service}', [CustomerBookingController::class, 'store'])->middleware('throttle:10,1')->name('booking.store');
    });

    // Sign in (a customer who is already signed in is sent back to the portal)
    Route::middleware(RedirectIfCustomer::class)->group(function () {
        Route::get('/login', [CustomerLoginController::class, 'create'])->name('login');
        Route::post('/login', [CustomerLoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
        Route::get('/signup', [CustomerRegistrationController::class, 'create'])->name('register');
        Route::post('/signup', [CustomerRegistrationController::class, 'store'])->middleware('throttle:30,1')->name('register.store');
        Route::get('/verify', [CustomerVerificationController::class, 'create'])->name('verify');
        Route::post('/verify', [CustomerVerificationController::class, 'store'])->middleware('throttle:10,1')->name('verify.store');
        Route::post('/verify/resend', [CustomerVerificationController::class, 'resend'])->middleware('throttle:3,1')->name('verify.resend');
        Route::get('/forgot-password', [CustomerPasswordResetController::class, 'create'])->name('password.request');
        Route::post('/forgot-password', [CustomerPasswordResetController::class, 'store'])->middleware('throttle:5,1')->name('password.email');
        Route::get('/reset-password', [CustomerPasswordResetController::class, 'edit'])->name('password.reset');
        Route::post('/reset-password', [CustomerPasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
    });

    // Everything below needs a signed-in customer account
    Route::middleware(EnsureUserIsCustomer::class)->group(function () {
        Route::post('/account/logout', [CustomerLoginController::class, 'destroy'])->name('logout');

        // Pros who cover a saved address for a service (booking form, direct booking)
        Route::get('/book/{service}/providers', [CustomerBookingController::class, 'providers'])->middleware('throttle:60,1')->name('booking.providers');

        // Booking deposit
        Route::get('/bookings/{booking}/deposit', [CustomerDepositController::class, 'show'])->name('booking.checkout');
        Route::post('/bookings/{booking}/deposit', [CustomerDepositController::class, 'store'])->middleware('throttle:10,1')->name('booking.deposit');
        Route::get('/bookings/{booking}/deposit/return', [CustomerDepositController::class, 'return'])->name('booking.deposit.return');
        Route::get('/bookings/{booking}/confirmed', [CustomerDepositController::class, 'confirmed'])->name('booking.confirmed');

        // My bookings (like the app's Bookings tab and booking details)
        Route::get('/bookings', [CustomerBookingsController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/{booking}', [CustomerBookingsController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{booking}/quote/approve', [CustomerBookingsController::class, 'approveQuote'])->middleware('throttle:10,1')->name('bookings.quote.approve');
        Route::post('/bookings/{booking}/cancel', [CustomerBookingsController::class, 'cancel'])->middleware('throttle:10,1')->name('bookings.cancel');
        Route::post('/bookings/{booking}/reschedule', [CustomerBookingsController::class, 'reschedule'])->middleware('throttle:10,1')->name('bookings.reschedule');
        Route::post('/bookings/{booking}/review', [CustomerBookingsController::class, 'review'])->middleware('throttle:10,1')->name('bookings.review');
        Route::get('/bookings/{booking}/invoice', [CustomerBookingsController::class, 'invoice'])->name('bookings.invoice');
        Route::get('/bookings/{booking}/balance', [CustomerBalanceController::class, 'show'])->name('bookings.balance');
        Route::post('/bookings/{booking}/balance', [CustomerBalanceController::class, 'store'])->middleware('throttle:10,1')->name('bookings.balance.pay');
        Route::get('/bookings/{booking}/balance/return', [CustomerBalanceController::class, 'return'])->name('bookings.balance.return');
        // Chat (Firestore) is still the design preview
        Route::get('/bookings/{booking}/chat', fn (string $booking) => view('customer.bookings.chat', Preview::chat($booking)))->name('bookings.chat');
        Route::post('/bookings/{booking}/chat', fn () => back())->name('bookings.chat.send');

        // Account
        Route::get('/notifications', [CustomerNotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/{notification}', [CustomerNotificationController::class, 'show'])->whereNumber('notification')->name('notifications.show');
        Route::post('/notifications/read-all', [CustomerNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::get('/account/profile', [CustomerProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/account/profile', [CustomerProfileController::class, 'update'])->name('profile.update');
        Route::post('/account/avatar', [CustomerProfileController::class, 'updateAvatar'])->name('profile.avatar');
        Route::delete('/account/avatar', [CustomerProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');
        Route::put('/account/password', [CustomerProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('profile.password');
        Route::put('/account/notification-preferences', fn () => back()->with('status', 'Notification preferences saved.'))->name('profile.preferences');
        Route::post('/account/logout-everywhere', [CustomerProfileController::class, 'logoutEverywhere'])->name('profile.logout-everywhere');
        Route::get('/account/addresses', [CustomerAddressController::class, 'index'])->name('addresses.index');
        Route::post('/account/addresses', [CustomerAddressController::class, 'store'])->middleware('throttle:20,1')->name('addresses.store');
        Route::post('/account/addresses/{address}/default', [CustomerAddressController::class, 'makeDefault'])->whereNumber('address')->name('addresses.default');
        Route::delete('/account/addresses/{address}', [CustomerAddressController::class, 'destroy'])->whereNumber('address')->name('addresses.destroy');

        // Address search (Google Places, proxied so the key stays on the server)
        Route::middleware('throttle:60,1')->prefix('/account/places')->name('places.')->group(function () {
            Route::get('/autocomplete', [CustomerPlaceController::class, 'autocomplete'])->name('autocomplete');
            Route::get('/details', [CustomerPlaceController::class, 'details'])->name('details');
            Route::get('/reverse', [CustomerPlaceController::class, 'reverse'])->name('reverse');
        });

        // Help & support (tickets live in Firestore, shared with the app and the admin console)
        Route::get('/help', [CustomerSupportController::class, 'index'])->name('support.index');
        Route::post('/help', [CustomerSupportController::class, 'store'])->middleware('throttle:10,1')->name('support.store');
        Route::get('/help/{ticket}', [CustomerSupportController::class, 'show'])->name('support.show');
        Route::post('/help/{ticket}/reply', [CustomerSupportController::class, 'reply'])->middleware('throttle:20,1')->name('support.reply');
        Route::post('/help/{ticket}/reopen', [CustomerSupportController::class, 'reopen'])->middleware('throttle:10,1')->name('support.reopen');
    });
});
