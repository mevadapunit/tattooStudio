<?php

declare(strict_types=1);

use App\Http\Controllers\Spa\Money\CardPaymentsController;
use App\Http\Controllers\Spa\Money\ExpenseCatalogController;
use App\Http\Controllers\Spa\Money\ExpenseController;
use App\Http\Controllers\Spa\Money\PaymentController;
use App\Http\Controllers\Spa\Money\PaymentFormController;
use App\Http\Controllers\Spa\Money\ReportController;
use Illuminate\Support\Facades\Route;

// Module: money (payments, installments, card reimbursements, expenses, reports, card payments).
// ADMIN, SALES and ARTIST; never the front desk (the form requests refuse Studio Admin).
// Payments and expenses keep the Blade "limited tier" lock; the 1099 report stays open on Limited Access.
Route::middleware('spa.auth:ADMIN,SALES,ARTIST')->prefix('money')->name('money.')->group(function (): void {
    Route::middleware('restrict.limited.tier')->group(function (): void {
        Route::prefix('payments')->name('payments.')->group(function (): void {
            Route::controller(PaymentFormController::class)->group(function (): void {
                Route::get('/artists', 'artists')->name('artists');
                Route::get('/options', 'options')->name('options');
                Route::get('/artist-customers', 'artistCustomers')->name('artist-customers');
                Route::get('/customer-check', 'customerCheck')->name('customer-check');
                Route::post('/walk-in-consent', 'walkInConsent')->middleware('throttle:10,1')->name('walk-in-consent');
                Route::post('/walk-in-customers', 'walkInCustomer')->middleware('throttle:30,1')->name('walk-in-customers');
                Route::get('/prefill', 'prefill')->name('prefill');
                Route::get('/walk-in-prefill', 'walkInPrefill')->name('walk-in-prefill');
            });
            Route::controller(PaymentController::class)->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/summary', 'summary')->name('summary');
                Route::get('/customers', 'customers')->name('customers');
                Route::get('/export', 'export')->middleware('throttle:20,1')->name('export');
                Route::post('/', 'store')->middleware('throttle:30,1')->name('store');
                Route::post('/archive', 'archive')->name('archive');
                Route::post('/clear-cc', 'clearMany')->name('clear-cc');
                Route::get('/{id}', 'show')->whereNumber('id')->name('show');
                Route::put('/{id}', 'update')->whereNumber('id')->name('update');
                Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
                Route::post('/{id}/installments', 'addInstallment')->whereNumber('id')->middleware('throttle:30,1')->name('installments.store');
                Route::delete('/{id}/installments/{index}', 'deleteInstallment')->whereNumber(['id', 'index'])->name('installments.destroy');
                Route::post('/{id}/installments/{index}/reimburse', 'reimburse')->whereNumber(['id', 'index'])->name('installments.reimburse');
                Route::post('/{id}/clear-cc', 'clearOne')->whereNumber('id')->name('clear-cc-one');
                Route::get('/{id}/invoice.pdf', 'invoicePdf')->whereNumber('id')->name('invoice-pdf');
                Route::post('/{id}/receipt', 'receipt')->whereNumber('id')->middleware('throttle:10,1')->name('receipt');
                Route::post('/{id}/aftercare', 'aftercare')->whereNumber('id')->middleware('throttle:10,1')->name('aftercare');
                Route::post('/{id}/bill-image', 'storeBill')->whereNumber('id')->middleware('throttle:20,1')->name('bill.store');
                Route::delete('/{id}/bill-image', 'destroyBill')->whereNumber('id')->name('bill.destroy');
            });
        });

        Route::prefix('reports')->name('reports.')->controller(ReportController::class)->group(function (): void {
            Route::get('/payments', 'payments')->name('payments');
            Route::get('/cc-due', 'ccDue')->name('cc-due');
        });

        Route::prefix('expenses')->name('expenses.')->group(function (): void {
            Route::prefix('catalog')->name('catalog.')->controller(ExpenseCatalogController::class)->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/counts', 'counts')->name('counts');
                Route::post('/', 'store')->name('store');
                Route::put('/{id}', 'update')->whereNumber('id')->name('update');
                Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
            });
            Route::controller(ExpenseController::class)->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/summary', 'summary')->name('summary');
                Route::get('/items', 'items')->name('items');
                Route::get('/report', 'report')->name('report');
                Route::get('/export', 'export')->middleware('throttle:20,1')->name('export');
                Route::post('/', 'store')->name('store');
                Route::post('/archive', 'archive')->name('archive');
                Route::get('/{id}', 'show')->whereNumber('id')->name('show');
                Route::put('/{id}', 'update')->whereNumber('id')->name('update');
                Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
            });
        });
    });

    Route::prefix('reports/1099')->name('reports.1099.')->controller(ReportController::class)->group(function (): void {
        Route::get('/', 'index1099')->name('index');
        Route::get('/summary.pdf', 'summaryPdf')->middleware('throttle:20,1')->name('summary-pdf');
        Route::get('/artists/{artistId}/pdf', 'artistPdf')->whereNumber('artistId')->middleware('throttle:20,1')->name('artist-pdf');
        Route::post('/email', 'email')->middleware('throttle:10,1')->name('email');
        Route::post('/clear-cc', 'clearCc')->name('clear-cc');
    });

    Route::prefix('card-payments')->name('card-payments.')->controller(CardPaymentsController::class)->group(function (): void {
        Route::get('/', 'status')->name('status');
        Route::post('/connect', 'connect')->middleware('throttle:10,1')->name('connect');
        Route::post('/dashboard', 'dashboard')->middleware('throttle:10,1')->name('dashboard');
    });
});
