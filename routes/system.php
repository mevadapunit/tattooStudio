<?php

use App\Http\Controllers\Admin\SubscriptionController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Machine endpoints kept from the old routes/web.php
|--------------------------------------------------------------------------
| Stripe webhook and the cron URLs hit by the hosting scheduler. Unchanged.
*/

Route::post('/stripe/webhook', [SubscriptionController::class, 'handleStripeWebhook'])
    ->middleware('api') // no CSRF (also listed in VerifyCsrfToken::$except)
    ->name('stripe.webhook');

route::get('/subscriptioncron', [SubscriptionController::class, 'cronCreateExpance'])->name('subscriptioncron');
route::get('/subscriptioncronexpense', [SubscriptionController::class, 'cronCreateExpenseNew'])->name('subscriptioncronexpense');


//Start: Testing Cron routes
//Send one-time reminder emails for appointments scheduled for tomorrow
Route::get('/cron_appointment-reminders', function() {
    $allowed_ip = config('services.cron.allowed_ip');
    //$allowed_ip = '127.0.0.1';
    $currentIp = request()->ip();
    if (! $allowed_ip || request()->ip() !== $allowed_ip) {
        abort(403, 'Unauthorized access.');
    }
    Artisan::call('appointments:send-reminders');
    return response()->json(['message' => 'Appointment reminders sent successfully']);
})->name('cron.appointment-reminderss');

//Send two follow-up reminders for quotes with PriceProposed or DiscountOffered status (2 days and 4 days after creation)
Route::get('/cron_quote-reminders', function() {
    // For security, you might want to add authentication or IP restrictions
    // For security, you might want to add authentication or IP restrictions
    $allowed_ip = config('services.cron.allowed_ip');
    //$allowed_ip = '127.0.0.1';
    $currentIp = request()->ip();
    if (! $allowed_ip || request()->ip() !== $allowed_ip) {
        abort(403, 'Unauthorized access.');
    }
    Artisan::call('quotes:send-reminders');
    return response()->json(['message' => 'Quote reminders sent successfully']);
})->name('cron.quote-reminders');

//Send informed consent and medical history links 2 hours before confirmed or rescheduled appointments
Route::get('/cron_appointment-send-informed-consent', function() {
    // For security, you might want to add authentication or IP restrictions
    $allowed_ip = config('services.cron.allowed_ip');
    //$allowed_ip = '127.0.0.1';
    $currentIp = request()->ip();
    //echo "<pre>";print_r($currentIp);exit;
    if (! $allowed_ip || request()->ip() !== $allowed_ip) {
        abort(403, 'Unauthorized access.');
    }
    Artisan::call('appointment:send-informed-consent');
    return response()->json(['message' => 'Informed consent emails sent successfully']);
})->name('cron.appointment-send-informed-consent');

//Automatically marks pending referrals as Expired after 5 days. Runs daily at 12:00 AM.
Route::get('/cron_referral-expire', function() {
    // For security, you might want to add authentication or IP restrictions
    $allowed_ip = config('services.cron.allowed_ip');
    //$allowed_ip = '127.0.0.1';
    $currentIp = request()->ip();
    //echo "<pre>";print_r($currentIp);exit;
    if (! $allowed_ip || request()->ip() !== $allowed_ip) {
        abort(403, 'Unauthorized access.');
    }
    Artisan::call('referrals:expire');
    return response()->json(['message' => 'Expired referrals updated successfully!']);
})->name('cron.referral-expire');

//Run at 9 AM -Send follow-up emails for pending referrals on Day 2 and Day 4
Route::get('/cron_referrals-send-followups', function() {
    // For security, you might want to add authentication or IP restrictions
    $allowed_ip = config('services.cron.allowed_ip');
    //$allowed_ip = '127.0.0.1';
    $currentIp = request()->ip();
    //echo "<pre>";print_r($currentIp);exit;
    if (! $allowed_ip || request()->ip() !== $allowed_ip) {
        abort(403, 'Unauthorized access.');
    }
    Artisan::call('referrals:send-followups');
    return response()->json(['message' => 'Follow-up referral emails sent successfully!']);
})->name('cron.referrals-send-followups');

//Send two BBP expiration reminders to artists (15 days before and 1 day before expiration)
Route::get('/cron_bbp-check-expirations', function() {
    // For security, you might want to add authentication or IP restrictions
    $allowed_ip = config('services.cron.allowed_ip');
    //$allowed_ip = '127.0.0.1';
    $currentIp = request()->ip();
    //echo "<pre>";print_r($currentIp);exit;
    if (! $allowed_ip || request()->ip() !== $allowed_ip) {
        abort(403, 'Unauthorized access.');
    }
    Artisan::call('bbp:check-expirations');
    return response()->json(['message' => 'Sent BBP expiration reminders successfully!']);
})->name('cron.bbp-check-expirations');


//Runs ONCE  at 12:05 AM -Send travel-live notification emails to artists when their travel destinations become visible
Route::get('/cron_travel-send-notifications', function() {
    // For security, you might want to add authentication or IP restrictions
    $allowed_ip = config('services.cron.allowed_ip');
    //$allowed_ip = '127.0.0.1';
    $currentIp = request()->ip();
    //echo "<pre>";print_r($currentIp);exit;
    if (! $allowed_ip || request()->ip() !== $allowed_ip) {
        abort(403, 'Unauthorized access.');
    }
    Artisan::call('travel:send-notifications');
    return response()->json(['message' => 'Processed travel destinations successfully!']);
})->name('cron.travel-send-notifications');

// Send expiration notifications
Route::get('/cron_process-subscriptions', function() {
    $allowed_ip = config('services.cron.allowed_ip');
    //$allowed_ip = '127.0.0.1';
    if (! $allowed_ip || request()->ip() !== $allowed_ip) {
        abort(403, 'Unauthorized access.');
    }
    Artisan::call('subscriptions:process');
    return response()->json(['message' => 'Subscription processing completed']);
})->name('cron.process.subscriptions');



Route::get('/cron_subscriptions-renew-ach', function() {
    $allowed_ip = config('services.cron.allowed_ip');
    // $allowed_ip = '127.0.0.1';
    $currentIp = request()->ip();
    // if (! $allowed_ip || request()->ip() !== $allowed_ip) {
    //     abort(403, 'Unauthorized access.');
    // }
    Artisan::call('subscriptions:renew-ach');
    return response()->json(['message' => 'Renewal: Created new subscription successfully']);
})->name('cron.subscriptions-renew-ach');


// Process daily subscription expenses- expense creation with duplicate prevention, proper categorization,
Route::get('/cron_subscription-cron-expense', function() {
    //$allowed_ip = config('services.cron.allowed_ip');
    $allowed_ip = '127.0.0.1';
    if (! $allowed_ip || request()->ip() !== $allowed_ip) {
        abort(403, 'Unauthorized access.');
    }
    Artisan::call('app:subscription-cron-expense');
    return response()->json(['message' => 'Subscription expenses processing completed']);
})->name('cron.subscription-cron-expense');
