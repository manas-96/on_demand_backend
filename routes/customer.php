<?php

use App\Services\CustomerPortalPreview as Preview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer Web Portal (design preview)
|--------------------------------------------------------------------------
|
| Every customer page is wired to sample data from CustomerPortalPreview so the
| views can be clicked through before controllers exist. The POST/PUT/DELETE
| routes are stubs that only redirect to the next screen; they document the
| endpoints the real controllers must provide. Replace each closure with a
| controller action (keeping the route name) and drop the preview class.
|
*/

Route::name('customer.')->group(function () {
    $customer = fn (): array => ['customer' => Preview::customer()];

    // Browse (guests allowed)
    Route::get('/', fn (Request $request) => view('customer.home', Preview::home() + ['customer' => $request->boolean('signed_in') ? Preview::customer() : null]))->name('home');
    Route::get('/services', fn (Request $request) => view('customer.services.index', Preview::services($request->query('group')) + $customer()))->name('services.index');
    Route::get('/services/{category}', fn (string $category) => view('customer.services.show', Preview::category($category) + $customer()))->name('services.show');

    // Sign in
    Route::view('/login', 'customer.auth.login')->name('login');
    Route::post('/login', fn () => to_route('customer.verify'))->name('login.store');
    Route::view('/signup', 'customer.auth.register')->name('register');
    Route::post('/signup', fn () => to_route('customer.verify'))->name('register.store');
    Route::get('/verify', fn () => view('customer.auth.verify', ['maskedEmail' => 'jo•••@example.com', 'resendIn' => 42]))->name('verify');
    Route::post('/verify', fn () => to_route('customer.bookings.index'))->name('verify.store');
    Route::post('/verify/resend', fn () => back()->with('status', 'We sent you a new code.'))->name('verify.resend');
    Route::get('/forgot-password', fn () => view('customer.auth.forgot-password', ['email' => 'jordan.lee@example.com']))->name('password.request');
    Route::post('/forgot-password', fn () => to_route('customer.password.reset'))->name('password.email');
    Route::get('/reset-password', fn () => view('customer.auth.reset-password', ['maskedEmail' => 'jo•••@example.com']))->name('password.reset');
    Route::post('/reset-password', fn () => to_route('customer.login')->with('status', 'Password updated. Log in with your new password.'))->name('password.update');
    Route::post('/account/logout', fn () => to_route('customer.home'))->name('logout');

    // Book a service
    Route::get('/book/{service}', fn (string $service) => view('customer.booking.create', Preview::bookingForm($service) + $customer()))->name('booking.create');
    Route::post('/book/{service}', fn () => to_route('customer.booking.checkout', 'GAH-10482'))->name('booking.store');
    Route::get('/bookings/{booking}/deposit', fn (string $booking) => view('customer.booking.checkout', Preview::checkout($booking) + $customer()))->name('booking.checkout');
    Route::post('/bookings/{booking}/deposit', fn (string $booking) => to_route('customer.booking.confirmed', $booking))->name('booking.deposit');
    Route::get('/bookings/{booking}/confirmed', fn (string $booking) => view('customer.booking.confirmed', Preview::confirmed($booking) + $customer()))->name('booking.confirmed');

    // My bookings
    Route::get('/bookings', fn (Request $request) => view('customer.bookings.index', Preview::bookings($request->query('tab')) + $customer()))->name('bookings.index');
    Route::get('/bookings/{booking}', function (Request $request, string $booking) use ($customer) {
        return $booking === 'GAH-10421'
            ? view('customer.bookings.completed', Preview::completedBooking($booking, $request->boolean('paid')) + $customer())
            : view('customer.bookings.show', Preview::booking($booking, (string) $request->query('quote', 'pending')) + $customer());
    })->name('bookings.show');
    Route::post('/bookings/{booking}/quote/approve', fn (string $booking) => to_route('customer.bookings.show', [$booking, 'quote' => 'approved']))->name('bookings.quote.approve');
    Route::post('/bookings/{booking}/quote/reject', fn (string $booking) => to_route('customer.bookings.show', [$booking, 'quote' => 'rejected']))->name('bookings.quote.reject');
    Route::post('/bookings/{booking}/cancel', fn () => to_route('customer.bookings.index', ['tab' => 'cancelled'])->with('status', 'Booking cancelled.'))->name('bookings.cancel');
    Route::post('/bookings/{booking}/balance', fn (string $booking) => to_route('customer.bookings.show', [$booking, 'paid' => 1]))->name('bookings.balance');
    Route::post('/bookings/{booking}/review', fn () => back()->with('status', 'Thanks! Your review was submitted.'))->name('bookings.review');
    Route::get('/bookings/{booking}/invoice', fn (string $booking) => view('customer.bookings.invoice', Preview::invoice($booking) + $customer()))->name('bookings.invoice');
    Route::get('/bookings/{booking}/chat', fn (string $booking) => view('customer.bookings.chat', Preview::chat($booking) + $customer()))->name('bookings.chat');
    Route::post('/bookings/{booking}/chat', fn () => back())->name('bookings.chat.send');

    // Account
    Route::get('/notifications', fn (Request $request) => view('customer.account.notifications', Preview::notifications($request->query('filter')) + $customer()))->name('notifications.index');
    Route::post('/notifications/read-all', fn () => back()->with('status', 'All notifications marked as read.'))->name('notifications.read-all');
    Route::get('/account/profile', fn () => view('customer.account.profile', Preview::profile() + $customer()))->name('profile.edit');
    Route::put('/account/profile', fn () => back()->with('status', 'Profile saved.'))->name('profile.update');
    Route::post('/account/avatar', fn () => back()->with('status', 'Photo updated.'))->name('profile.avatar');
    Route::delete('/account/avatar', fn () => back()->with('status', 'Photo removed.'))->name('profile.avatar.destroy');
    Route::put('/account/password', fn () => back()->with('status', 'Password updated.'))->name('profile.password');
    Route::put('/account/notification-preferences', fn () => back()->with('status', 'Notification preferences saved.'))->name('profile.preferences');
    Route::post('/account/logout-everywhere', fn () => to_route('customer.login'))->name('profile.logout-everywhere');
    Route::get('/account/addresses', fn () => view('customer.account.addresses', ['addresses' => Preview::addresses()] + $customer()))->name('addresses.index');
    Route::post('/account/addresses', fn () => back()->with('status', 'Address saved.'))->name('addresses.store');
    Route::get('/account/addresses/{address}/edit', fn () => to_route('customer.addresses.index'))->name('addresses.edit');
    Route::post('/account/addresses/{address}/default', fn () => back()->with('status', 'Default address updated.'))->name('addresses.default');
    Route::delete('/account/addresses/{address}', fn () => back()->with('status', 'Address deleted.'))->name('addresses.destroy');

    // Help & support
    Route::get('/help', fn () => view('customer.support.index', Preview::support() + $customer()))->name('support.index');
    Route::post('/help', fn () => to_route('customer.support.show', 'TKT-2208'))->name('support.store');
    Route::get('/help/{ticket}', fn (string $ticket) => view('customer.support.show', Preview::ticket($ticket) + $customer()))->name('support.show');
    Route::post('/help/{ticket}/reply', fn () => back()->with('status', 'Reply sent.'))->name('support.reply');
    Route::post('/help/{ticket}/close', fn () => to_route('customer.support.index')->with('status', 'Ticket closed.'))->name('support.close');
});
