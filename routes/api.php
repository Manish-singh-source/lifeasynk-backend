<?php

use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SupportController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Customer\AccountController;
use App\Http\Controllers\Customer\BillController;
use App\Http\Controllers\Customer\BillingController;
use App\Http\Controllers\Customer\CalendarController;
use App\Http\Controllers\Customer\GoalController;
use App\Http\Controllers\Customer\HabitController;
use App\Http\Controllers\Customer\ImportantDateController;
use App\Http\Controllers\Customer\InsuranceController;
use App\Http\Controllers\Customer\LearningController;
use App\Http\Controllers\Customer\LoanController;
use App\Http\Controllers\Customer\MedicineController;
use App\Http\Controllers\Customer\MeetingController;
use App\Http\Controllers\Customer\MessageController;
use App\Http\Controllers\Customer\MoneyController;
use App\Http\Controllers\Customer\NoteController;
use App\Http\Controllers\Customer\ReminderController;
use App\Http\Controllers\Customer\SavingController;
use App\Http\Controllers\Customer\SubscriptionController;
use App\Http\Controllers\Customer\TaskController;
use Illuminate\Support\Facades\Route;

// Every route here is served under /api/v1 (see bootstrap/app.php).

// ======================      Customer API (web panel + mobile app)      ======================
Route::controller(AuthController::class)->prefix('auth')->name('auth.')->group(function () {
    Route::middleware('throttle:login')->group(function () {
        Route::post('/register', 'register')->name('register');
        Route::post('/login', 'login')->name('login');
        Route::post('/forgot-password', 'forgotPassword')->name('forgot-password');
        Route::post('/reset-password', 'resetPassword')->name('reset-password');
        // The token from the emailed link is the proof, so no sign-in is needed.
        Route::post('/verify-email', 'verifyEmail')->name('verify-email');
        Route::get('/verify-email', 'openVerifyLink')->name('verify-email.link');
    });

    Route::middleware(['auth:user', 'customer', 'throttle:api'])->group(function () {
        Route::post('/logout', 'logout')->name('logout');
        Route::get('/me', 'me')->name('me');
        Route::post('/email/verify', 'verifyCode')->name('email.verify');
        Route::post('/email/resend', 'resendCode')->name('email.resend');
    });
});

// Public plan catalogue.
Route::get('/plans', [BillingController::class, 'plans'])->middleware('throttle:api');

Route::middleware(['auth:user', 'customer', 'throttle:api'])->group(function () {
    // Profile, billing, help and announcements work on every plan.
    Route::controller(AccountController::class)->prefix('account')->group(function () {
        Route::get('/', 'show');
        Route::put('/', 'update');
        Route::delete('/', 'destroy');
        Route::put('/quiet-hours', 'quietHours');
        Route::put('/email', 'changeEmail');
        Route::delete('/email', 'cancelEmailChange');
        Route::put('/password', 'changePassword');
        Route::get('/devices', 'devices');
        Route::delete('/devices', 'signOutOthers');
        Route::delete('/devices/{id}', 'signOutDevice');
        Route::post('/export', 'export');
        Route::post('/keep', 'keep');
    });

    Route::controller(BillingController::class)->group(function () {
        Route::get('/plan', 'plan');
        Route::get('/billing/quote', 'quote');
        Route::post('/billing/checkout', 'checkout');
        Route::post('/billing/change', 'change');
        Route::post('/billing/cancel', 'cancel');
        Route::get('/billing/invoices', 'invoices');
    });

    Route::controller(MessageController::class)->group(function () {
        Route::get('/support-requests', 'index');
        Route::post('/support-requests', 'store');
        Route::get('/support-requests/{id}', 'show');
        Route::post('/support-requests/{id}/replies', 'reply');
        Route::get('/announcements', 'announcements');
        Route::post('/announcements/seen', 'seenAnnouncements');
    });

    // The number after "module:" is the module in config/modules.php.
    Route::controller(MedicineController::class)->prefix('medicines')->middleware('module:2')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/doses', 'today');
        Route::put('/{id}', 'update');
        Route::delete('/{id}', 'destroy');
        Route::get('/{id}/doses', 'history');
        Route::post('/{id}/logs', 'log');
        Route::post('/{id}/refill', 'refill');
    });

    Route::controller(BillController::class)->prefix('bills')->middleware('module:12')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/summary', 'summary');
        Route::put('/{id}', 'update');
        Route::delete('/{id}', 'destroy');
        Route::post('/{id}/pay', 'pay');
        Route::post('/{id}/unpay', 'unpay');
    });

    Route::controller(LoanController::class)->prefix('loans')->middleware('module:13')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/summary', 'summary');
        Route::put('/{id}', 'update');
        Route::delete('/{id}', 'destroy');
        Route::get('/{id}/schedule', 'schedule');
        Route::post('/{id}/pay', 'pay');
        Route::post('/{id}/unpay', 'unpay');
        Route::post('/{id}/correct', 'correct');
    });

    Route::controller(TaskController::class)->prefix('tasks')->middleware('module:15')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::put('/{id}', 'update');
        Route::delete('/{id}', 'destroy');
    });

    Route::controller(MeetingController::class)->prefix('meetings')->middleware('module:29')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/overlaps', 'overlaps');
        Route::get('/{id}', 'show');
        Route::put('/{id}', 'update');
        Route::put('/{id}/notes', 'notes');
        Route::delete('/{id}', 'destroy');
    });

    Route::controller(ReminderController::class)->prefix('reminders')->middleware('module:21')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/today', 'today');
        Route::put('/{id}', 'update');
        Route::put('/{id}/on', 'switch');
        Route::post('/{id}/logs', 'log');
        Route::delete('/{id}', 'destroy');
    });

    Route::controller(MoneyController::class)->prefix('money')->middleware('module:30')->group(function () {
        Route::get('/summary', 'summary');
        Route::get('/categories', 'categories');
        Route::get('/entries', 'index');
        Route::post('/entries', 'store');
        Route::put('/entries/{id}', 'update');
        Route::delete('/entries/{id}', 'destroy');
        Route::put('/budgets', 'budgets');
    });

    Route::controller(SubscriptionController::class)->prefix('subscriptions')->middleware('module:14')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/summary', 'summary');
        Route::get('/renewals', 'renewals');
        Route::delete('/renewals/{id}', 'destroyRenewal');
        Route::put('/{id}', 'update');
        Route::delete('/{id}', 'destroy');
        Route::post('/{id}/cancel', 'cancel');
        Route::post('/{id}/resume', 'resume');
    });

    Route::controller(InsuranceController::class)->prefix('insurance')->middleware('module:32')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/payments', 'payments');
        Route::delete('/payments/{id}', 'destroyPayment');
        Route::put('/{id}', 'update');
        Route::delete('/{id}', 'destroy');
        Route::post('/{id}/pay', 'pay');
    });

    Route::controller(SavingController::class)->prefix('savings')->middleware('module:35')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::put('/{id}', 'update');
        Route::put('/{id}/value', 'value');
        Route::delete('/{id}', 'destroy');
    });

    Route::controller(NoteController::class)->prefix('notes')->middleware('module:23')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/{id}', 'show');
        Route::put('/{id}', 'update');
        Route::delete('/{id}', 'destroy');
    });

    Route::controller(ImportantDateController::class)->prefix('important-dates')->middleware('module:19')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::put('/{id}', 'update');
        Route::delete('/{id}', 'destroy');
    });

    Route::controller(LearningController::class)->prefix('learning')->middleware('module:9')->group(function () {
        Route::get('/', 'index');
        Route::post('/items', 'store');
        Route::put('/items/{id}', 'update');
        Route::put('/items/{id}/done', 'done');
        Route::delete('/items/{id}', 'destroy');
        Route::put('/notes/{date}', 'note');
    });

    Route::middleware('module:16')->group(function () {
        Route::controller(GoalController::class)->prefix('goals')->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'store');
            Route::put('/{id}', 'update');
            Route::put('/{id}/progress', 'progress');
            Route::delete('/{id}', 'destroy');
        });
        Route::controller(HabitController::class)->prefix('habits')->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'store');
            Route::put('/{id}', 'update');
            Route::post('/{id}/logs', 'log');
            Route::delete('/{id}', 'destroy');
        });
    });

    Route::controller(CalendarController::class)->group(function () {
        Route::get('/calendar', 'index')->middleware('module:17');
        Route::middleware('module:26')->prefix('notifications')->group(function () {
            Route::get('/', 'notifications');
            Route::get('/alerts', 'alerts');
            Route::post('/seen', 'seen');
        });
    });
});

// ======================      Admin API (main admin panel)      ======================
Route::prefix('admin')->name('admin.')->group(function () {
    Route::controller(AdminAuthController::class)->prefix('auth')->name('auth.')->group(function () {
        Route::post('/login', 'login')->middleware('throttle:login')->name('login');
        Route::post('/forgot-password', 'forgotPassword')->middleware('throttle:login')->name('forgot-password');
        Route::post('/reset-password', 'resetPassword')->middleware('throttle:login')->name('reset-password');

        Route::middleware(['auth:admin_web,admin', 'admin', 'throttle:api'])->group(function () {
            Route::post('/logout', 'logout')->name('logout');
            Route::get('/me', 'me')->name('me');
        });
    });

    Route::middleware(['auth:admin_web,admin', 'admin', 'throttle:api'])->group(function () {
        Route::controller(AdminCustomerController::class)->prefix('users')->group(function () {
            Route::get('/', 'index')->name('users.index');
            Route::get('/{id}', 'show')->name('users.show');
            Route::put('/{id}/status', 'status')->name('users.status');
            Route::post('/{id}/emails', 'email')->name('users.emails');
            Route::delete('/{id}', 'destroy')->name('users.destroy');
        });

        Route::controller(SupportController::class)->prefix('support-requests')->group(function () {
            Route::get('/', 'index');
            Route::get('/{id}', 'show');
            Route::post('/{id}/replies', 'reply');
            Route::put('/{id}/status', 'status');
        });

        Route::controller(PlanController::class)->group(function () {
            Route::get('/plans', 'index');
            Route::post('/plans', 'save');
            Route::get('/account-plans', 'customers');
            Route::post('/account-plans/{id}/extend-trial', 'extendTrial');
        });

        Route::controller(PaymentController::class)->group(function () {
            Route::get('/payments', 'index');
            Route::get('/payments/{id}', 'show');
            Route::post('/payments/{id}/refund', 'refund');
            Route::get('/coupons', 'coupons');
            Route::post('/coupons', 'storeCoupon');
            Route::put('/coupons/{id}/end', 'endCoupon');
        });

        Route::controller(ReportController::class)->group(function () {
            Route::get('/overview', 'overview')->name('overview');
            Route::get('/reports/income', 'business');
            Route::get('/health', 'health');
            Route::get('/audit-logs', 'auditLogs')->name('audit-logs.index');
        });

        Route::controller(ContentController::class)->group(function () {
            Route::get('/announcements', 'announcements');
            Route::get('/announcements/audiences', 'audiences');
            Route::post('/announcements', 'announce');
            Route::get('/master-lists', 'masterLists');
            Route::post('/master-lists', 'addItem');
            Route::put('/master-lists/{id}', 'updateItem');
            Route::get('/settings', 'settings');
            Route::put('/settings/modules/{no}', 'module');
            Route::put('/settings/min-version', 'minVersion');
        });
    });
});
