<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BootstrapController;
use App\Http\Controllers\Api\V1\MapListingsController;
use App\Http\Controllers\Api\V1\MatchListingsController;
use App\Http\Controllers\Api\V1\OwnerPortalController;
use App\Http\Controllers\Api\V1\PublicInquiryController;
use App\Http\Controllers\Api\V1\PublicListingController;
use App\Http\Controllers\Api\V1\PublicOwnerController;
use App\Http\Controllers\Api\V1\StaffCustomerController;
use App\Http\Controllers\Api\V1\StaffDeviceTokenController;
use App\Http\Controllers\Api\V1\StaffInquiryController;
use App\Http\Controllers\Api\V1\StaffMatchController;
use App\Http\Controllers\Api\V1\StaffNotificationController;
use App\Http\Controllers\Api\V1\StaffViewingController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Public catalog, bootstrap & lead capture
    Route::get('/bootstrap', BootstrapController::class)->name('bootstrap');
    Route::get('/map/properties', MapListingsController::class)->name('map.properties');
    Route::get('/listings', [PublicListingController::class, 'index'])->name('listings.index');
    Route::get('/listings/match', MatchListingsController::class)->name('listings.match');
    Route::get('/listings/{code}', [PublicListingController::class, 'show'])->name('listings.show');
    Route::post('/listings/{code}/viewings', [PublicListingController::class, 'requestViewing'])->name('listings.viewings.store');

    Route::post('/inquiries', [PublicInquiryController::class, 'store'])->name('inquiries.store');

    Route::post('/owner-submissions', [PublicOwnerController::class, 'submitProperty'])->name('owners.submissions.store');
    Route::post('/owner-requests', [PublicOwnerController::class, 'submitChangeRequest'])->name('owners.requests.store');
    Route::get('/owner-requests/{trackingCode}', [PublicOwnerController::class, 'track'])->name('owners.requests.show');

    // Authenticated Owner Portal
    Route::prefix('owner/portal')->name('owners.portal.')->group(function (): void {
        Route::post('/login', [OwnerPortalController::class, 'login'])->name('login');
        Route::get('/dashboard', [OwnerPortalController::class, 'dashboard'])->name('dashboard');
        Route::post('/requests', [OwnerPortalController::class, 'submitRequest'])->name('requests.store');
        Route::post('/logout', [OwnerPortalController::class, 'logout'])->name('logout');
    });

    // Authentication
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');

    // Authenticated Staff & Agent Mobile Operations
    Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');

        Route::get('/staff/customers', [StaffCustomerController::class, 'index'])->name('staff.customers.index');
        Route::get('/staff/customers/{customer}', [StaffCustomerController::class, 'show'])->name('staff.customers.show');
        Route::post('/staff/customers/{customer}/reveal-phone', [StaffCustomerController::class, 'revealPhone'])->name('staff.customers.reveal-phone');
        Route::post('/staff/customers/{customer}/interactions', [StaffCustomerController::class, 'logInteraction'])->name('staff.customers.interactions.store');

        Route::get('/staff/inquiries', [StaffInquiryController::class, 'index'])->name('staff.inquiries.index');
        Route::patch('/staff/inquiries/{inquiry}/status', [StaffInquiryController::class, 'updateStatus'])->name('staff.inquiries.status');

        Route::get('/staff/viewings', [StaffViewingController::class, 'index'])->name('staff.viewings.index');
        Route::post('/staff/viewings', [StaffViewingController::class, 'store'])->name('staff.viewings.store');
        Route::patch('/staff/viewings/{viewing}/status', [StaffViewingController::class, 'updateStatus'])->name('staff.viewings.status');
        Route::patch('/staff/viewings/{viewing}/reschedule', [StaffViewingController::class, 'reschedule'])->name('staff.viewings.reschedule');

        Route::get('/staff/notifications', [StaffNotificationController::class, 'index'])->name('staff.notifications.index');
        Route::post('/staff/notifications/{notificationId}/read', [StaffNotificationController::class, 'markRead'])->name('staff.notifications.read');
        Route::get('/staff/matches', StaffMatchController::class)->name('staff.matches.index');
        Route::post('/staff/device-tokens', [StaffDeviceTokenController::class, 'store'])->name('staff.device-tokens.store');
    });
});
