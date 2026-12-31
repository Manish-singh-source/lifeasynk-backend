<?php

use App\Http\Controllers\AdminAuditLogController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminOverviewController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ApiDomainController;
use Illuminate\Support\Facades\Route;

// Every route here is served under /api/v1 (see bootstrap/app.php).

// ======================      Customer API (web panel + mobile app)      ======================
Route::controller(AuthController::class)->prefix('auth')->name('auth.')->group(function () {
    Route::middleware('throttle:login')->group(function () {
        Route::post('/register', 'register')->name('register');
        Route::post('/login', 'login')->name('login');
        Route::post('/forgot-password', 'forgotPassword')->name('forgot-password');
        Route::post('/reset-password', 'resetPassword')->name('reset-password');
    });

    Route::middleware(['auth:user', 'customer', 'throttle:api'])->group(function () {
        Route::post('/logout', 'logout')->name('logout');
        Route::get('/me', 'me')->name('me');
        Route::post('/email/verify', 'verifyEmail')->name('email.verify');
        Route::post('/email/resend', 'resendCode')->name('email.resend');
    });
    Route::post('/verify-email', 'verifyEmail')->middleware(['auth:user', 'customer', 'throttle:api']);
});

// Contract aliases used by the web panel. The older /auth/me and email-code
// routes remain available for the mobile client.
Route::middleware(['auth:user', 'customer', 'throttle:api'])->controller(ApiDomainController::class)->group(function () {
    Route::get('/account', 'account');
    Route::get('/plan', 'plan');
    Route::get('/billing/quote', 'quote');
    Route::post('/billing/checkout', 'checkout');
    Route::post('/billing/change', 'change');
    Route::post('/billing/cancel', 'cancel');
    Route::get('/billing/invoices', 'invoices');
    Route::get('/tasks', 'tasks');
    Route::post('/tasks', 'storeTask');
    Route::put('/tasks/{id}', 'updateTask');
    Route::delete('/tasks/{id}', 'deleteTask');
    Route::get('/medicines/doses', 'doses');
    Route::get('/medicines/{id}/doses', 'doses');
    Route::get('/medicines', 'medicines');
    Route::post('/medicines', 'storeMedicine');
    Route::put('/medicines/{id}', 'updateMedicine');
    Route::delete('/medicines/{id}', 'deleteMedicine');
    Route::post('/medicines/{id}/logs', 'logDose');
    Route::post('/medicines/{id}/refill', 'refill');
});

// Public plan catalogue.
Route::get('/plans', [ApiDomainController::class, 'plans']);

// ======================      Admin API (main admin panel)      ======================
Route::prefix('admin')->name('admin.')->group(function () {
    Route::controller(AdminAuthController::class)->prefix('auth')->name('auth.')->group(function () {
        Route::post('/login', 'login')->middleware('throttle:login')->name('login');
        Route::post('/verify', 'verify')->middleware('throttle:login')->name('verify');
        Route::post('/forgot-password', 'forgotPassword')->middleware('throttle:login')->name('forgot-password');
        Route::post('/reset-password', 'resetPassword')->middleware('throttle:login')->name('reset-password');

        Route::middleware(['auth:admin_web,admin', 'admin', 'throttle:api'])->group(function () {
            Route::post('/logout', 'logout')->name('logout');
            Route::get('/me', 'me')->name('me');
        });
    });

    Route::middleware(['auth:admin_web,admin', 'admin', 'throttle:api'])->group(function () {
        Route::get('/overview', [ApiDomainController::class, 'overview'])->name('overview');

        Route::controller(AdminUserController::class)->middleware('admin:super,support')->group(function () {
            Route::get('/users', 'index')->name('users.index');
            Route::get('/users/{user}', 'show')->name('users.show');
            Route::put('/users/{user}/status', 'updateStatus')->name('users.status');
            Route::post('/users/{user}/reset-link', 'sendResetLink')->name('users.reset-link');
        });

        Route::post('/users/{id}/emails', [ApiDomainController::class, 'emailUser'])->middleware('admin:super,support');
        Route::delete('/users/{id}', [ApiDomainController::class, 'deleteUser'])->middleware('admin:super');

        Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->middleware('admin:super')->name('audit-logs.index');

        Route::get('/support-requests', [ApiDomainController::class, 'supportRequests']);
        Route::get('/support-requests/{id}', [ApiDomainController::class, 'supportRequest']);
        Route::post('/support-requests/{id}/replies', [ApiDomainController::class, 'reply']);
        Route::put('/support-requests/{id}/status', [ApiDomainController::class, 'supportStatus']);
        Route::get('/account-plans', [ApiDomainController::class, 'accountPlans']);
        Route::post('/account-plans/{id}/extend-trial', [ApiDomainController::class, 'extendTrial']);
        Route::get('/payments', [ApiDomainController::class, 'adminPayments']);
        Route::get('/payments/{id}', [ApiDomainController::class, 'adminPayment']);
        Route::post('/payments/{id}/refund', [ApiDomainController::class, 'refund'])->middleware('admin:super,finance');
        Route::get('/plans', [ApiDomainController::class, 'adminPlans']);
        Route::post('/plans', [ApiDomainController::class, 'savePlan'])->middleware('admin:super');
        Route::get('/coupons', [ApiDomainController::class, 'coupons']);
        Route::post('/coupons', [ApiDomainController::class, 'storeCoupon'])->middleware('admin:super,finance');
        Route::put('/coupons/{id}/end', [ApiDomainController::class, 'endCoupon'])->middleware('admin:super,finance');
        Route::get('/reports/income', [ApiDomainController::class, 'incomeReport']);
        Route::get('/announcements', [ApiDomainController::class, 'announcements']);
        Route::get('/announcements/audiences', [ApiDomainController::class, 'audiences']);
        Route::post('/announcements', [ApiDomainController::class, 'storeAnnouncement']);
        Route::get('/master-lists', [ApiDomainController::class, 'masterLists']);
        Route::post('/master-lists', [ApiDomainController::class, 'storeMasterList']);
        Route::put('/master-lists/{id}', [ApiDomainController::class, 'updateMasterList']);
        Route::get('/settings', [ApiDomainController::class, 'settings']);
        Route::put('/settings/modules/{no}', [ApiDomainController::class, 'module']);
        Route::put('/settings/min-version', [ApiDomainController::class, 'minVersion']);
        Route::get('/health', [ApiDomainController::class, 'health']);
    });
});
