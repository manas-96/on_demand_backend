<?php

use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\ProviderRegistrationController;
use App\Http\Controllers\Api\V1\ChatNotificationController;
use App\Http\Controllers\Api\V1\Customer\CustomerAddressController;
use App\Http\Controllers\Api\V1\Customer\CustomerCategoryController;
use App\Http\Controllers\Api\V1\Customer\CustomerProviderController;
use App\Http\Controllers\Api\V1\Customer\CustomerRequestController;
use App\Http\Controllers\Api\V1\DeviceTokenController;
use App\Http\Controllers\Api\V1\Provider\PartnerOfferController;
use App\Http\Controllers\Api\V1\Provider\ProviderAccountController;
use App\Http\Controllers\Api\V1\Provider\ProviderBidController;
use App\Http\Controllers\Api\V1\Provider\ProviderDashboardController;
use App\Http\Controllers\Api\V1\Provider\ProviderEarningController;
use App\Http\Controllers\Api\V1\Provider\ProviderPayoutController;
use App\Http\Controllers\Api\V1\Provider\ProviderQuoteController;
use App\Http\Controllers\Api\V1\Provider\ProviderRequestController;
use App\Http\Controllers\Api\V1\Provider\ProviderSupportController;
use App\Http\Controllers\Api\V1\Provider\ProviderTechnicianController;
use App\Http\Controllers\Api\V1\StripeWebhookController;
use App\Http\Controllers\Api\V1\Technician\TechnicianJobController;
use App\Http\Controllers\Api\V1\UserNotificationController;
use App\Http\Controllers\FirebaseTokenController;
use App\Http\Controllers\PrivacyPolicyController;
use App\Http\Controllers\SupportController;
use App\Http\Middleware\EnsureProviderIsOnboarded;
use App\Http\Middleware\EnsureUserCanWorkJobs;
use App\Http\Middleware\EnsureUserIsProvider;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - V1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // Public Auth & Settings
    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:30,1');
    Route::post('/provider/register', [ProviderRegistrationController::class, 'register'])->middleware('throttle:5,10');
    Route::post('/auth/verify-email-otp', [AuthController::class, 'verifyEmailOtp']);
    Route::post('/auth/resend-email-otp', [AuthController::class, 'resendEmailOtp'])->middleware('throttle:3,1');
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
    Route::post('/stripe/webhook', StripeWebhookController::class);
    Route::get('/privacy-policy', [PrivacyPolicyController::class, 'apiShow']);
    Route::post('/support', [SupportController::class, 'apiStore'])->middleware('throttle:5,1');

    Route::get('/settings', function () {
        $settings = SystemSetting::getSettings();

        return response()->json([
            'success' => true,
            'data' => [
                'tax_rate' => (float) $settings->tax_rate,
                'tax_rate_decimal' => round((float) $settings->tax_rate / 100, 4),
                'platform_fee' => (float) $settings->platform_fee,
                'min_booking_fee' => (float) $settings->min_booking_fee,
            ],
        ]);
    });

    // Public customer catalog: guests can browse before signing in (read-only, no user data).
    Route::prefix('customer')->middleware('throttle:300,1')->group(function () {
        Route::get('/categories', [CustomerCategoryController::class, 'index']);
        Route::get('/categories/{id}', [CustomerCategoryController::class, 'show']);
        Route::get('/categories/{id}/subcategories', [CustomerCategoryController::class, 'subcategories']);
        Route::get('/banners', [CustomerCategoryController::class, 'banners']);
        Route::get('/videos', [CustomerCategoryController::class, 'videos']);
        Route::get('/providers', [CustomerProviderController::class, 'index']);
    });

    // Protected API Endpoints
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Device Token Registration
        Route::post('/device-token', [DeviceTokenController::class, 'store']);
        Route::delete('/device-token', [DeviceTokenController::class, 'destroy']);

        // In-App Notification History
        Route::get('/notifications', [UserNotificationController::class, 'index']);
        Route::post('/notifications/{id}/read', [UserNotificationController::class, 'read']);
        Route::post('/notifications/read-all', [UserNotificationController::class, 'readAll']);

        // Chat / Firestore Push Notification Dispatcher
        Route::post('/chat/notify', [ChatNotificationController::class, 'notify']);

        // Firebase Authentication custom token (sign in to Firestore as this user)
        Route::post('/firebase/token', FirebaseTokenController::class)->middleware('throttle:30,1');

        // Admin Promotional Push Notification API
        Route::post('/admin/notifications/promotional', [AdminNotificationController::class, 'sendPromotionalApi']);

        // Customer APIs
        Route::prefix('customer')->group(function () {
            // Customer Addresses
            Route::get('/addresses', [CustomerAddressController::class, 'index']);
            Route::post('/addresses', [CustomerAddressController::class, 'store']);
            Route::put('/addresses/{id}', [CustomerAddressController::class, 'update']);
            Route::delete('/addresses/{id}', [CustomerAddressController::class, 'destroy']);
            Route::post('/addresses/{id}/default', [CustomerAddressController::class, 'setDefault']);

            // Customer Requests
            Route::get('/requests', [CustomerRequestController::class, 'index']);
            Route::post('/requests', [CustomerRequestController::class, 'store']);
            Route::get('/requests/{id}', [CustomerRequestController::class, 'show']);
            Route::post('/requests/{id}/cancel', [CustomerRequestController::class, 'cancel']);
            Route::post('/requests/{id}/reschedule', [CustomerRequestController::class, 'reschedule']);
            Route::get('/requests/{id}/bids', [CustomerRequestController::class, 'bids']);
            Route::get('/requests/{id}/quote', [CustomerRequestController::class, 'getQuote']);
            Route::get('/requests/{id}/invoice/download', [CustomerRequestController::class, 'downloadInvoice']);
            Route::post('/bids/{bidId}/negotiate', [CustomerRequestController::class, 'negotiate']);
            Route::post('/bids/{bidId}/select', [CustomerRequestController::class, 'selectBid']);
            Route::post('/quotes/{quoteId}/approve', [CustomerRequestController::class, 'approveQuote']);
            Route::get('/requests/{id}/payment-summary', [CustomerRequestController::class, 'paymentSummary']);
            Route::post('/requests/{id}/payment-intent', [CustomerRequestController::class, 'paymentIntent']);
            Route::post('/requests/{id}/payment-confirm', [CustomerRequestController::class, 'confirmPayment']);
            Route::get('/requests/{id}/review', [CustomerRequestController::class, 'getReview']);
            Route::post('/requests/{id}/review', [CustomerRequestController::class, 'storeReview']);
        });

        // Provider APIs (mobile provider app): approved, verified providers only. {id} is a service request id or request number.
        Route::prefix('provider')->middleware([EnsureUserIsProvider::class, EnsureProviderIsOnboarded::class])->group(function () {
            Route::get('/dashboard', [ProviderDashboardController::class, 'show']);

            Route::get('/requests', [ProviderRequestController::class, 'index']);
            Route::get('/requests/{id}', [ProviderRequestController::class, 'show']);
            Route::post('/requests/{id}/accept', [ProviderRequestController::class, 'accept']);
            Route::post('/requests/{id}/assign-technician', [ProviderRequestController::class, 'assignTechnician']);
            Route::put('/requests/{id}/crew', [ProviderRequestController::class, 'setCrew']);
            Route::post('/requests/{id}/crew', [ProviderRequestController::class, 'addHelper']);
            Route::delete('/requests/{id}/crew/{technician}', [ProviderRequestController::class, 'removeHelper'])->whereNumber('technician');
            Route::get('/requests/{id}/partner-candidates', [PartnerOfferController::class, 'candidates']);
            Route::post('/requests/{id}/partner-offers', [PartnerOfferController::class, 'store'])->middleware('throttle:20,1');
            Route::post('/partner-offers/{offer}/withdraw', [PartnerOfferController::class, 'withdraw'])->whereNumber('offer');
            Route::get('/job-offers', [PartnerOfferController::class, 'inbox']);
            Route::post('/job-offers/{offer}/accept', [PartnerOfferController::class, 'accept'])->whereNumber('offer');
            Route::post('/job-offers/{offer}/decline', [PartnerOfferController::class, 'decline'])->whereNumber('offer');
            Route::get('/requests/{id}/technician-location', [ProviderRequestController::class, 'technicianLocation']);
            Route::get('/requests/{id}/invoice/download', [ProviderRequestController::class, 'downloadInvoice']);
            Route::post('/requests/{requestId}/bid', [ProviderBidController::class, 'submitBid']);

            Route::post('/quotes/{quoteId}/approve', [ProviderQuoteController::class, 'approve']);
            Route::put('/quotes/{quoteId}', [ProviderQuoteController::class, 'update']);

            Route::get('/technicians', [ProviderTechnicianController::class, 'index']);
            Route::post('/technicians', [ProviderTechnicianController::class, 'store']);
            Route::post('/technicians/{id}/toggle-status', [ProviderTechnicianController::class, 'toggleStatus']);

            Route::get('/earnings', [ProviderEarningController::class, 'index']);

            Route::get('/payouts', [ProviderPayoutController::class, 'index']);
            Route::get('/payouts/history', [ProviderPayoutController::class, 'history']);
            Route::post('/payouts', [ProviderPayoutController::class, 'store'])->middleware('throttle:10,1');
            Route::put('/payout-account', [ProviderPayoutController::class, 'updateAccount'])->middleware('throttle:10,1');

            Route::get('/profile', [ProviderAccountController::class, 'show']);
            Route::put('/profile', [ProviderAccountController::class, 'update']);
            Route::put('/profile/password', [ProviderAccountController::class, 'updatePassword']);
            Route::post('/profile/upgrade-to-company', [ProviderAccountController::class, 'upgradeToCompany']);
            Route::get('/self-technician', [ProviderAccountController::class, 'selfTechnician']);
            Route::put('/self-technician', [ProviderAccountController::class, 'updateSelfTechnician']);

            Route::get('/support/bookings', [ProviderSupportController::class, 'bookings']);
        });

        // Technician APIs
        // Technician job API: technicians, and providers who also do jobs themselves.
        Route::prefix('technician')->middleware(EnsureUserCanWorkJobs::class)->group(function () {
            Route::get('/duty-status', [TechnicianJobController::class, 'getDutyStatus']);
            Route::post('/duty-status', [TechnicianJobController::class, 'toggleDutyStatus']);
            Route::post('/location', [TechnicianJobController::class, 'updateLocation']);
            Route::get('/jobs', [TechnicianJobController::class, 'myJobs']);
            Route::get('/jobs/{assignmentId}', [TechnicianJobController::class, 'show']);
            Route::get('/jobs/{assignmentId}/quote-status', [TechnicianJobController::class, 'checkQuoteStatus']);
            Route::post('/jobs/{assignmentId}/accept', [TechnicianJobController::class, 'acceptJob']);
            Route::post('/jobs/{assignmentId}/arrive', [TechnicianJobController::class, 'markArrived']);
            Route::post('/jobs/{assignmentId}/inspection', [TechnicianJobController::class, 'submitInspection']);
            Route::post('/jobs/{assignmentId}/quote', [TechnicianJobController::class, 'submitQuote']);
            Route::post('/jobs/{assignmentId}/progress', [TechnicianJobController::class, 'updateProgress']);
            Route::get('/jobs/{assignmentId}/invoice', [TechnicianJobController::class, 'getInvoice']);
            Route::get('/jobs/{assignmentId}/invoice/download', [TechnicianJobController::class, 'downloadInvoice']);
            Route::post('/jobs/{assignmentId}/complete', [TechnicianJobController::class, 'completeJob']);
            Route::get('/ratings', [TechnicianJobController::class, 'getRatingSummary']);
        });

    });

});
